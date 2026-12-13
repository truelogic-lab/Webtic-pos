<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Accounting\JournalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BankTransactionController extends Controller
{
    public function overview()
    {
        $accounts = $this->accountBalances();

        $summary = [
            'cash_at_hand' => round(
                $accounts->where('account_type', 'cash')->sum('balance'), 2
            ),
            'mobile_money' => round(
                $accounts->where('account_type', 'mpesa')->sum('balance'), 2
            ),
            'bank_balance' => round(
                $accounts->where('account_type', 'bank')->sum('balance'), 2
            ),
        ];

        $recent = DB::table('journal_entries as je')
            ->leftJoin('journal_entry_lines as lines', 'lines.journal_entry_id', '=', 'je.id')
            ->select(
                'je.id',
                'je.reference',
                'je.entry_date',
                'je.description',
                'je.source_type',
                'je.status',
                'je.notes',
                DB::raw('COALESCE(SUM(lines.debit), 0) as amount')
            )
            ->whereIn('je.status', ['posted', 'reversed'])
            ->groupBy(
                'je.id',
                'je.reference',
                'je.entry_date',
                'je.description',
                'je.source_type',
                'je.status',
                'je.notes'
            )
            ->orderByDesc('je.entry_date')
            ->orderByDesc('je.id')
            ->limit(20)
            ->get();

        return response()->json([
            'summary' => $summary,
            'accounts' => $accounts,
            'recent_postings' => $recent,
        ]);
    }

    public function chartOfAccounts(Request $request)
    {
        $validated = $request->validate([
            'type' => ['nullable', 'in:asset,liability,equity,revenue,expense'],
            'search' => ['nullable', 'string', 'max:100'],
            'active' => ['sometimes', 'in:true,false,1,0'],
        ]);

        $query = DB::table('chart_of_accounts as coa')
            ->leftJoin('chart_of_accounts as parent', 'parent.id', '=', 'coa.parent_id')
            ->select(
                'coa.*',
                'parent.code as parent_code',
                'parent.name as parent_name'
            );

        if (!empty($validated['type'])) {
            $query->where('coa.type', $validated['type']);
        }

        if (array_key_exists('active', $validated)) {
            $active = filter_var(
                $validated['active'],
                FILTER_VALIDATE_BOOLEAN
            );

            $query->where('coa.is_active', $active);
        }

        if (!empty($validated['search'])) {
            $search = $validated['search'];

            $query->where(function ($q) use ($search) {
                $q->where('coa.code', 'like', "%{$search}%")
                    ->orWhere('coa.name', 'like', "%{$search}%");
            });
        }

        return response()->json([
            'data' => $query->orderBy('coa.code')->get(),
        ]);
    }

    public function dailyJournal(Request $request)
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date'],
        ]);

        $date = $validated['date'] ?? now()->toDateString();

        $entries = DB::table('journal_entries')
            ->whereDate('entry_date', $date)
            ->whereIn('status', ['posted', 'reversed'])
            ->orderBy('id')
            ->get();

        $ids = $entries->pluck('id');

        $lines = DB::table('journal_entry_lines as lines')
            ->join('chart_of_accounts as coa', 'coa.id', '=', 'lines.account_id')
            ->whereIn('lines.journal_entry_id', $ids)
            ->select(
                'lines.*',
                'coa.code as account_code',
                'coa.name as account_name',
                'coa.type as account_type'
            )
            ->orderBy('lines.id')
            ->get()
            ->groupBy('journal_entry_id');

        $debit = 0;
        $credit = 0;

        $entries = $entries->map(function ($entry) use (
            $lines,
            &$debit,
            &$credit
        ) {
            $entry->lines = $lines->get($entry->id, collect())->values();

            $entry->total_debit = round(
                $entry->lines->sum(fn ($line) => (float) $line->debit), 2
            );

            $entry->total_credit = round(
                $entry->lines->sum(fn ($line) => (float) $line->credit), 2
            );

            $debit += $entry->total_debit;
            $credit += $entry->total_credit;

            return $entry;
        });

        return response()->json([
            'date' => $date,
            'entries' => $entries,
            'summary' => [
                'total_debit' => round($debit, 2),
                'total_credit' => round($credit, 2),
                'difference' => round($debit - $credit, 2),
                'is_balanced' => abs($debit - $credit) < 0.01,
            ],
        ]);
    }

    public function postSale(Request $request, JournalService $journalService)
    {
        $data = $request->validate([
            'entry_date' => ['required', 'date'],
            'financial_account_id' => ['required', 'integer', 'exists:financial_accounts,id'],
            'reference' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.account_id' => ['required', 'integer', 'exists:chart_of_accounts,id'],
            'lines.*.description' => ['required', 'string', 'max:255'],
            'lines.*.amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
        ]);

        $financialLedger = $this->financialLedgerId($data['financial_account_id']);

        $accountIds = collect($data['lines'])
            ->pluck('account_id')
            ->unique();

        $revenueAccounts = DB::table('chart_of_accounts')
            ->whereIn('id', $accountIds)
            ->where('type', 'revenue')
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        if ($revenueAccounts->count() !== $accountIds->count()) {
            throw ValidationException::withMessages([
                'lines' => 'Every selected account must be an active revenue account.',
            ]);
        }

        $total = round(collect($data['lines'])->sum(
            fn ($line) => (float) $line['amount']
        ), 2);

        if ($total <= 0) {
            throw ValidationException::withMessages([
                'lines' => 'The sale total must be greater than zero.',
            ]);
        }

        $journalLines = [[
            'account_id' => $financialLedger,
            'debit' => $total,
            'credit' => 0,
            'description' => 'Sale received',
        ]];

        foreach ($data['lines'] as $line) {
            $journalLines[] = [
                'account_id' => (int) $line['account_id'],
                'debit' => 0,
                'credit' => round((float) $line['amount'], 2),
                'description' => $line['description'],
            ];
        }

        $data['amount'] = $total;
        $data['description'] = 'Sales income';
        $data['notes'] = $data['notes'] ?? null;

        return $this->postTransaction(
            $data,
            'sale',
            $request,
            $journalService,
            $journalLines
        );
    }

    public function postExpenses(Request $request, JournalService $journalService)
    {
        $data = $request->validate([
            'entry_date' => ['required', 'date'],
            'financial_account_id' => ['required', 'integer', 'exists:financial_accounts,id'],
            'reference' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.account_id' => ['required', 'integer', 'distinct', 'exists:chart_of_accounts,id'],
            'lines.*.description' => ['required', 'string', 'max:255'],
            'lines.*.amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
        ]);

        $financialAccount = DB::table('financial_accounts')
            ->where('id', $data['financial_account_id'])
            ->where('is_active', true)
            ->first();

        if (!$financialAccount || !in_array($financialAccount->account_type, ['cash', 'mpesa', 'bank'], true)) {
            throw ValidationException::withMessages([
                'financial_account_id' => 'Select an active cash, M-Pesa or bank account for this expense.',
            ]);
        }

        $accountIds = collect($data['lines'])->pluck('account_id')->unique();

        $expenseAccounts = DB::table('chart_of_accounts')
            ->whereIn('id', $accountIds)
            ->where('type', 'expense')
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        if ($expenseAccounts->count() !== $accountIds->count()) {
            throw ValidationException::withMessages([
                'lines' => 'Every selected account must be an active expense account.',
            ]);
        }

        $result = DB::transaction(function () use (
            $data,
            $financialAccount,
            $expenseAccounts,
            $journalService,
            $request
        ) {
            $created = [];

            foreach ($data['lines'] as $line) {
                $account = $expenseAccounts->get($line['account_id']);
                $amount = round((float) $line['amount'], 2);

                $expense = \App\Models\Expense::create([
                    'title' => $line['description'],
                    'category' => $account->name,
                    'description' => $data['notes'] ?? null,
                    'amount' => $amount,
                    'date' => $data['entry_date'],
                    'payment_method' => $financialAccount->account_type,
                    'created_by' => $request->user()->id,
                    'icon' => 'ri-wallet-line',
                ]);

                $journal = $journalService->post([
                    'entry_date' => $data['entry_date'],
                    'description' => 'Expense: ' . $line['description'],
                    'source_type' => 'expense',
                    'source_id' => $expense->id,
                    'notes' => trim(
                        (($data['reference'] ?? '') ? 'Reference: ' . $data['reference'] . '. ' : '') .
                        ($data['notes'] ?? '')
                    ) ?: null,
                    'lines' => [
                        [
                            'account_id' => (int) $account->id,
                            'debit' => $amount,
                            'credit' => 0,
                            'description' => $line['description'],
                        ],
                        [
                            'account_id' => (int) $financialAccount->account_id,
                            'debit' => 0,
                            'credit' => $amount,
                            'description' => 'Paid from ' . $financialAccount->name,
                        ],
                    ],
                ], $request->user()->id);

                $created[] = [
                    'expense' => $expense,
                    'journal' => $journal,
                ];
            }

            return $created;
        });

        return response()->json([
            'message' => 'Expenses posted successfully.',
            'data' => $result,
        ], 201);
    }

    public function transfer(Request $request, JournalService $journalService)
    {
        $data = $request->validate([
            'entry_date' => ['required', 'date'],
            'financial_account_id' => ['required', 'integer', 'exists:financial_accounts,id'],
            'destination_financial_account_id' => ['required', 'integer', 'different:financial_account_id', 'exists:financial_accounts,id'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'description' => ['required', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string'],
        ]);

        $from = $this->financialLedgerId($data['financial_account_id']);
        $to = $this->financialLedgerId($data['destination_financial_account_id']);

        return $this->postTransaction(
            $data,
            'transfer',
            $request,
            $journalService,
            [
                [
                    'account_id' => $to,
                    'debit' => $data['amount'],
                    'credit' => 0,
                    'description' => 'Transfer received',
                ],
                [
                    'account_id' => $from,
                    'debit' => 0,
                    'credit' => $data['amount'],
                    'description' => 'Transfer sent',
                ],
            ]
        );
    }

    public function ownerEquity(Request $request, JournalService $journalService)
    {
        $data = $request->validate([
            'entry_date' => ['required', 'date'],
            'equity_type' => ['required', 'in:contribution,draw'],
            'financial_account_id' => ['required', 'integer', 'exists:financial_accounts,id'],
            'equity_account_id' => ['required', 'integer', 'exists:chart_of_accounts,id'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'description' => ['required', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string'],
        ]);

        $equity = DB::table('chart_of_accounts')
            ->where('id', $data['equity_account_id'])
            ->where('type', 'equity')
            ->where('is_active', true)
            ->first();

        if (!$equity) {
            throw ValidationException::withMessages([
                'equity_account_id' => 'Select an active equity account.',
            ]);
        }

        $moneyLedger = $this->financialLedgerId($data['financial_account_id']);

        $lines = $data['equity_type'] === 'contribution'
            ? [
                [
                    'account_id' => $moneyLedger,
                    'debit' => $data['amount'],
                    'credit' => 0,
                    'description' => 'Owner capital received',
                ],
                [
                    'account_id' => $equity->id,
                    'debit' => 0,
                    'credit' => $data['amount'],
                    'description' => $data['description'],
                ],
            ]
            : [
                [
                    'account_id' => $equity->id,
                    'debit' => $data['amount'],
                    'credit' => 0,
                    'description' => 'Owner drawings',
                ],
                [
                    'account_id' => $moneyLedger,
                    'debit' => 0,
                    'credit' => $data['amount'],
                    'description' => 'Owner withdrawal',
                ],
            ];

        return $this->postTransaction(
            $data,
            'owner_equity',
            $request,
            $journalService,
            $lines
        );
    }

    public function manualJournal(Request $request, JournalService $journalService)
    {
        $data = $request->validate([
            'entry_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:60'],
            'notes' => ['required', 'string'],
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.account_id' => ['required', 'integer', 'distinct', 'exists:chart_of_accounts,id'],
            'lines.*.debit' => ['required', 'numeric', 'min:0'],
            'lines.*.credit' => ['required', 'numeric', 'min:0'],
            'lines.*.description' => ['nullable', 'string', 'max:500'],
        ]);

        return $this->postTransaction(
            $data,
            'journal_entry',
            $request,
            $journalService,
            $data['lines']
        );
    }

    private function postTransaction(
        array $data,
        string $type,
        Request $request,
        JournalService $journalService,
        array $lines
    ) {
        $result = DB::transaction(function () use (
            $data,
            $type,
            $request,
            $journalService,
            $lines
        ) {
            $reference = ($data['reference'] ?? null) ?: (
                'BT-' . Str::upper(Str::random(14))
            );

            if (DB::table('bank_transactions')->where('reference', $reference)->exists()) {
                throw ValidationException::withMessages([
                    'reference' => 'This transaction reference already exists.',
                ]);
            }

            $amount = $type === 'journal_entry'
                ? collect($lines)->sum(fn ($line) => (float) $line['debit'])
                : (float) $data['amount'];

            $transactionId = DB::table('bank_transactions')->insertGetId([
                'reference' => $reference,
                'type' => $type,
                'entry_date' => $data['entry_date'],
                'description' => $data['description'],
                'amount' => round($amount, 2),
                'financial_account_id' => $data['financial_account_id'] ?? null,
                'destination_financial_account_id' => $data['destination_financial_account_id'] ?? null,
                'equity_account_id' => $data['equity_account_id'] ?? null,
                'equity_type' => $data['equity_type'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $request->user()->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $journal = $journalService->post([
                'entry_date' => $data['entry_date'],
                'description' => $data['description'],
                'source_type' => 'bank_transaction',
                'source_id' => $transactionId,
                'notes' => $data['notes'] ?? null,
                'lines' => $lines,
            ], $request->user()->id);

            DB::table('bank_transactions')
                ->where('id', $transactionId)
                ->update([
                    'journal_entry_id' => $journal->id,
                    'updated_at' => now(),
                ]);

            return [
                'transaction' => DB::table('bank_transactions')
                    ->where('id', $transactionId)
                    ->first(),
                'journal' => $journal,
            ];
        });

        return response()->json([
            'message' => 'Transaction posted successfully.',
            'data' => $result,
        ], 201);
    }

    private function financialLedgerId(int $id): int
    {
        $account = DB::table('financial_accounts')
            ->where('id', $id)
            ->where('is_active', true)
            ->first();

        if (!$account) {
            throw ValidationException::withMessages([
                'financial_account_id' => 'Select an active money account.',
            ]);
        }

        return (int) $account->account_id;
    }

    private function accountBalances()
    {
        return DB::table('financial_accounts as fa')
            ->join('chart_of_accounts as coa', 'coa.id', '=', 'fa.account_id')
            ->leftJoin('journal_entry_lines as lines', 'lines.account_id', '=', 'coa.id')
            ->leftJoin('journal_entries as je', function ($join) {
                $join->on('je.id', '=', 'lines.journal_entry_id')
                    ->where('je.status', '=', 'posted');
            })
            ->where('fa.is_active', true)
            ->select(
                'fa.id',
                'fa.name',
                'fa.account_type',
                'fa.account_id',
                'coa.code',
                'coa.normal_balance',
                DB::raw('COALESCE(SUM(CASE WHEN je.id IS NOT NULL THEN lines.debit ELSE 0 END), 0) as debit_total'),
                DB::raw('COALESCE(SUM(CASE WHEN je.id IS NOT NULL THEN lines.credit ELSE 0 END), 0) as credit_total')
            )
            ->groupBy(
                'fa.id',
                'fa.name',
                'fa.account_type',
                'fa.account_id',
                'coa.code',
                'coa.normal_balance'
            )
            ->orderBy('fa.name')
            ->get()
            ->map(function ($account) {
                $debit = (float) $account->debit_total;
                $credit = (float) $account->credit_total;

                $account->balance = round(
                    $account->normal_balance === 'debit'
                        ? $debit - $credit
                        : $credit - $debit,
                    2
                );

                unset($account->debit_total, $account->credit_total);

                return $account;
            });
    }
}
