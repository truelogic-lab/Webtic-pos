<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Accounting\JournalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FinancialAccountOpeningBalanceController extends Controller
{
    public function store(
        Request $request,
        int $id,
        JournalService $journalService
    ) {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999999'],
            'entry_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $entry = DB::transaction(function () use (
            $request,
            $id,
            $validated,
            $journalService
        ) {
            $account = DB::table('financial_accounts')
                ->where('id', $id)
                ->lockForUpdate()
                ->first();

            if (!$account) {
                abort(404, 'Financial account not found.');
            }

            if (!$account->is_active) {
                throw ValidationException::withMessages([
                    'account' => 'This financial account is inactive.',
                ]);
            }

            if (($account->currency_code ?? 'KES') !== 'KES') {
                throw ValidationException::withMessages([
                    'currency_code' => 'Opening balance posting currently supports KES accounts only.',
                ]);
            }

            $alreadyPosted = DB::table('journal_entries')
                ->where('source_type', 'financial_account_opening_balance')
                ->where('source_id', $account->id)
                ->whereIn('status', ['posted', 'reversed'])
                ->exists();

            if ($alreadyPosted || (float) $account->opening_balance > 0) {
                throw ValidationException::withMessages([
                    'opening_balance' => 'An opening balance has already been recorded for this account.',
                ]);
            }

            $equityAccount = DB::table('chart_of_accounts')
                ->where('code', '3900')
                ->where('is_active', true)
                ->first();

            if (!$equityAccount) {
                throw ValidationException::withMessages([
                    'accounting' => 'Opening Balance Equity account 3900 is missing or inactive.',
                ]);
            }

            $amount = round((float) $validated['amount'], 2);

            $posted = $journalService->post([
                'entry_date' => $validated['entry_date'],
                'description' => 'Opening balance - ' . $account->name,
                'source_type' => 'financial_account_opening_balance',
                'source_id' => $account->id,
                'notes' => $validated['notes'] ?? null,
                'lines' => [
                    [
                        'account_id' => $account->account_id,
                        'debit' => $amount,
                        'credit' => 0,
                        'description' => 'Opening balance',
                    ],
                    [
                        'account_id' => $equityAccount->id,
                        'debit' => 0,
                        'credit' => $amount,
                        'description' => 'Opening balance equity offset',
                    ],
                ],
            ], $request->user()->id);

            DB::table('financial_accounts')
                ->where('id', $account->id)
                ->update([
                    'opening_balance' => $amount,
                    'updated_at' => now(),
                ]);

            return $posted;
        });

        return response()->json([
            'message' => 'Opening balance posted successfully.',
            'data' => $entry,
        ], 201);
    }
}
