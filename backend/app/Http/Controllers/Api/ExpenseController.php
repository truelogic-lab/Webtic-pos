<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Register;
use App\Services\Accounting\JournalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ExpenseController extends Controller
{
    public function index()
    {
        return Expense::latest()->get();
    }

    public function store(Request $request, JournalService $journalService)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'date' => 'required|date',
            'icon' => 'nullable|string|max:100',
        ]);

        return DB::transaction(function () use ($validated, $journalService, $request) {
            $cashAccount = DB::table('financial_accounts')
                ->where('account_type', 'cash')
                ->where('is_active', true)
                ->first();

            $expenseAccount = DB::table('chart_of_accounts')
                ->where('code', '6900')
                ->where('is_active', true)
                ->first();

            if (!$cashAccount || !$expenseAccount) {
                throw ValidationException::withMessages([
                    'accounting' => 'Configure an active cash account and expense account 6900 before recording expenses.',
                ]);
            }

            $register = Register::where('user_id', $request->user()->id)
                ->where('status', 'open')
                ->latest()
                ->first();

            $expense = Expense::create([
                'title' => $validated['title'],
                'category' => $validated['category'],
                'amount' => $validated['amount'],
                'date' => $validated['date'],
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
                        'account_id' => $cashAccount->account_id,
                        'debit' => 0,
                        'credit' => $validated['amount'],
                        'description' => 'Cash paid',
                    ],
                ],
            ], $request->user()->id);

            return response()->json($expense, 201);
        });
    }

    public function destroy(Expense $expense)
    {
        return DB::transaction(function () use ($expense) {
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

            $expense->delete();

            return response()->json([
                'message' => 'Expense deleted and its accounting entry reversed successfully.',
            ]);
        });
    }
}
