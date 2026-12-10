<?php

namespace App\Services\Accounting;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use InvalidArgumentException;

class JournalService
{
    /**
     * Create and post a balanced journal entry.
     *
     * Every journal entry must have at least two lines.
     * Total debits must equal total credits.
     */
    public function post(array $data, ?int $userId = null): object
    {
        $validator = Validator::make($data, [
            'entry_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:1000'],
            'source_type' => ['nullable', 'string', 'max:100'],
            'source_id' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string'],
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.account_id' => [
                'required',
                'integer',
                'distinct',
            ],
            'lines.*.debit' => [
                'required',
                'numeric',
                'min:0',
            ],
            'lines.*.credit' => [
                'required',
                'numeric',
                'min:0',
            ],
            'lines.*.description' => [
                'nullable',
                'string',
                'max:500',
            ],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $lines = $data['lines'];

        $totalDebit = 0;
        $totalCredit = 0;
        $accountIds = [];

        foreach ($lines as $index => $line) {
            $debit = $this->toCents($line['debit']);
            $credit = $this->toCents($line['credit']);

            if ($debit < 0 || $credit < 0) {
                throw ValidationException::withMessages([
                    "lines.$index" => 'Amounts cannot be negative.',
                ]);
            }

            if ($debit > 0 && $credit > 0) {
                throw ValidationException::withMessages([
                    "lines.$index" => 'A journal line cannot contain both a debit and a credit.',
                ]);
            }

            if ($debit === 0 && $credit === 0) {
                throw ValidationException::withMessages([
                    "lines.$index" => 'Each journal line must have a debit or credit amount.',
                ]);
            }

            $totalDebit += $debit;
            $totalCredit += $credit;

            $accountIds[] = (int) $line['account_id'];
        }

        if ($totalDebit <= 0 || $totalCredit <= 0) {
            throw ValidationException::withMessages([
                'lines' => 'A journal entry must contain both debit and credit amounts.',
            ]);
        }

        if ($totalDebit !== $totalCredit) {
            throw ValidationException::withMessages([
                'lines' => 'Journal entry is not balanced. Total debits must equal total credits.',
            ]);
        }

        return DB::transaction(function () use (
            $data,
            $lines,
            $accountIds,
            $userId
        ) {
            $accounts = DB::table('chart_of_accounts')
                ->whereIn('id', array_unique($accountIds))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach (array_unique($accountIds) as $accountId) {
                $account = $accounts->get($accountId);

                if (!$account) {
                    throw ValidationException::withMessages([
                        'lines' => "Accounting account ID {$accountId} does not exist.",
                    ]);
                }

                if (!$account->is_active) {
                    throw ValidationException::withMessages([
                        'lines' => "Accounting account {$account->name} is inactive.",
                    ]);
                }
            }

            // Prevent a source transaction from being posted more than once.
            // The database unique index provides the final concurrency safeguard.
            if (
                !empty($data['source_type']) &&
                !empty($data['source_id'])
            ) {
                $alreadyPosted = DB::table('journal_entries')
                    ->where('source_type', $data['source_type'])
                    ->where('source_id', $data['source_id'])
                    ->exists();

                if ($alreadyPosted) {
                    throw ValidationException::withMessages([
                        'source_id' => 'An accounting entry already exists for this transaction.',
                    ]);
                }
            }

            $reference = 'JE-' . Str::upper(Str::random(16));

            $entryId = DB::table('journal_entries')->insertGetId([
                'reference' => $reference,
                'entry_date' => $data['entry_date'],
                'description' => $data['description'],
                'source_type' => $data['source_type'] ?? null,
                'source_id' => $data['source_id'] ?? null,
                'status' => 'posted',
                'created_by' => $userId,
                'posted_at' => now(),
                'notes' => $data['notes'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($lines as $line) {
                DB::table('journal_entry_lines')->insert([
                    'journal_entry_id' => $entryId,
                    'account_id' => $line['account_id'],
                    'debit' => round((float) $line['debit'], 2),
                    'credit' => round((float) $line['credit'], 2),
                    'description' => $line['description'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return DB::table('journal_entries')
                ->where('id', $entryId)
                ->first();
        });
    }

    /**
     * Convert a monetary amount into cents for comparison.
     */
    private function toCents($amount): int
    {
        $amount = (float) $amount;

        if (!is_finite($amount) || $amount > 999999999999) {
            throw new InvalidArgumentException('Invalid journal amount.');
        }

        return (int) round($amount * 100);
    }
}
