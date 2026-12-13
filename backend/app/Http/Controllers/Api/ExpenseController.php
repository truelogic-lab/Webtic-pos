<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Register;
use App\Services\Accounting\JournalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ExpenseController extends Controller
{
    public function index()
    {
        return Expense::query()
            ->leftJoin('users', 'users.id', '=', 'expenses.created_by')
            ->select('expenses.*', 'users.name as created_by_name')
            ->latest('expenses.date')
            ->latest('expenses.id')
            ->get();
    }

    public function store(Request $request, JournalService $journalService)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'amount' => 'required|numeric|min:0.01|max:9999999999',
            'date' => 'required|date',
            'payment_method' => [
                'required',
                Rule::in(['cash', 'mpesa', 'bank']),
            ],
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,pdf,webp|max:5120',
            'icon' => 'nullable|string|max:100',
        ]);

        $attachmentPath = null;

        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')
                ->store('expenses', 'public');
        }

        try {
            $expense = DB::transaction(function () use (
                $validated,
                $journalService,
                $request,
                $attachmentPath
            ) {
                $financialAccount = DB::table('financial_accounts')
                    ->where('account_type', $validated['payment_method'])
                    ->where('is_active', true)
                    ->first();

                $expenseAccount = DB::table('chart_of_accounts')
                    ->where('code', '6900')
                    ->where('is_active', true)
                    ->first();

                if (!$financialAccount || !$expenseAccount) {
                    throw ValidationException::withMessages([
                        'accounting' => 'Configure an active ' .
                            strtoupper($validated['payment_method']) .
                            ' financial account and active expense account 6900 before recording this expense.',
                    ]);
                }

                $register = null;

                if ($validated['payment_method'] === 'cash') {
                    $register = Register::where('user_id', $request->user()->id)
                        ->where('status', 'open')
                        ->latest()
                        ->first();
                }

                $expense = Expense::create([
                    'title' => $validated['title'],
                    'category' => $validated['category'],
                    'description' => $validated['description'] ?? null,
                    'amount' => $validated['amount'],
                    'date' => $validated['date'],
                    'payment_method' => $validated['payment_method'],
                    'attachment_path' => $attachmentPath,
                    'created_by' => $request->user()->id,
                    'icon' => $validated['icon'] ?? 'ri-wallet-line',
                    'register_id' => $register?->id,
                ]);

                $journalService->post([
                    'entry_date' => $validated['date'],
                    'description' => 'Expense: ' . $expense->title,
                    'source_type' => 'expense',
                    'source_id' => $expense->id,
                    'lines' => [
                        [
                            'account_id' => $expenseAccount->id,
                            'debit' => $validated['amount'],
                            'credit' => 0,
                            'description' => $expense->category,
                        ],
                        [
                            'account_id' => $financialAccount->account_id,
                            'debit' => 0,
                            'credit' => $validated['amount'],
                            'description' => strtoupper($validated['payment_method']) . ' paid',
                        ],
                    ],
                ], $request->user()->id);

                return $expense;
            });

            return response()->json($expense, 201);
        } catch (\Throwable $e) {
            if ($attachmentPath) {
                Storage::disk('public')->delete($attachmentPath);
            }

            throw $e;
        }
    }

    public function attachment(Expense $expense)
    {
        if (!$expense->attachment_path) {
            abort(404, 'This expense has no attachment.');
        }

        $disk = Storage::disk('public');

        if (!$disk->exists($expense->attachment_path)) {
            abort(404, 'The expense attachment was not found.');
        }

        $url = $disk->temporaryUrl(
            $expense->attachment_path,
            now()->addMinutes(5),
            [
                'ResponseContentDisposition' => 'inline',
            ]
        );

        return response()->json([
            'url' => $url,
        ]);
    }

    public function destroy(Expense $expense)
    {
        $attachmentPath = DB::transaction(function () use ($expense) {
            $expense = Expense::whereKey($expense->id)
                ->lockForUpdate()
                ->firstOrFail();

            $entry = DB::table('journal_entries')
                ->where('source_type', 'expense')
                ->where('source_id', $expense->id)
                ->lockForUpdate()
                ->first();

            if ($entry && $entry->status === 'posted') {
                $lines = DB::table('journal_entry_lines')
                    ->where('journal_entry_id', $entry->id)
                    ->get();

                if ($lines->count() < 2) {
                    abort(422, 'The expense journal entry cannot be reversed because its accounting lines are incomplete.');
                }

                $reversalId = DB::table('journal_entries')->insertGetId([
                    'reference' => 'REV-' . Str::upper(Str::random(12)),
                    'entry_date' => now()->toDateString(),
                    'description' => 'Reversal of ' . $entry->reference . ' - deleted expense',
                    'source_type' => 'journal_reversal',
                    'source_id' => $entry->id,
                    'status' => 'posted',
                    'created_by' => auth()->id(),
                    'posted_at' => now(),
                    'notes' => 'Expense deleted by administrator.',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                foreach ($lines as $line) {
                    DB::table('journal_entry_lines')->insert([
                        'journal_entry_id' => $reversalId,
                        'account_id' => $line->account_id,
                        'debit' => $line->credit,
                        'credit' => $line->debit,
                        'description' => 'Reversal: ' . ($line->description ?? ''),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                DB::table('journal_entries')
                    ->where('id', $entry->id)
                    ->update([
                        'status' => 'reversed',
                        'reversed_entry_id' => $reversalId,
                        'updated_at' => now(),
                    ]);
            } elseif ($entry && $entry->status !== 'reversed') {
                abort(422, 'This expense has an accounting entry that cannot be safely deleted.');
            }

            $path = $expense->attachment_path;
            $expense->delete();

            return $path;
        });

        if ($attachmentPath) {
            Storage::disk('public')->delete($attachmentPath);
        }

        return response()->json([
            'message' => 'Expense deleted and its accounting entry reversed successfully.',
        ]);
    }
}
