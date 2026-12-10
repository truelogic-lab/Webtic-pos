<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class BalanceSheetController extends Controller
{
    public function index(Request $request)
    {
        $asOf = $request->input('as_of', now()->toDateString());

        $request->validate([
            'as_of' => ['nullable', 'date'],
        ]);

        $date = Carbon::parse($asOf)->toDateString();
        $yearStart = Carbon::parse($date)->startOfYear()->toDateString();

        // Balance sheet accounts: cumulative balances up to the reporting date.
        $balances = DB::table('chart_of_accounts as coa')
            ->leftJoin('journal_entry_lines as lines', 'lines.account_id', '=', 'coa.id')
            ->leftJoin('journal_entries as entries', function ($join) use ($date) {
                $join->on('entries.id', '=', 'lines.journal_entry_id')
                    ->where('entries.status', '=', 'posted')
                    ->whereDate('entries.entry_date', '<=', $date);
            })
            ->whereIn('coa.type', ['asset', 'liability', 'equity'])
            ->where('coa.is_active', true)
            ->select(
                'coa.id',
                'coa.code',
                'coa.name',
                'coa.type',
                'coa.subtype',
                'coa.normal_balance',
                DB::raw('COALESCE(SUM(CASE WHEN entries.id IS NOT NULL THEN lines.debit ELSE 0 END), 0) as total_debit'),
                DB::raw('COALESCE(SUM(CASE WHEN entries.id IS NOT NULL THEN lines.credit ELSE 0 END), 0) as total_credit')
            )
            ->groupBy(
                'coa.id',
                'coa.code',
                'coa.name',
                'coa.type',
                'coa.subtype',
                'coa.normal_balance'
            )
            ->orderBy('coa.code')
            ->get()
            ->map(function ($account) {
                $debit = (float) $account->total_debit;
                $credit = (float) $account->total_credit;

                $account->balance = round(
                    $account->normal_balance === 'debit'
                        ? $debit - $credit
                        : $credit - $debit,
                    2
                );

                unset($account->total_debit, $account->total_credit);

                return $account;
            })
            ->filter(fn ($account) => abs($account->balance) >= 0.01)
            ->values();

        // Current financial-year profit or loss.
        $profitLoss = DB::table('journal_entry_lines as lines')
            ->join('journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
            ->join('chart_of_accounts as coa', 'coa.id', '=', 'lines.account_id')
            ->where('entries.status', 'posted')
            ->whereBetween('entries.entry_date', [$yearStart, $date])
            ->whereIn('coa.type', ['revenue', 'expense'])
            ->selectRaw("
                COALESCE(SUM(
                    CASE
                        WHEN coa.type = 'revenue' THEN lines.credit - lines.debit
                        WHEN coa.type = 'expense' THEN lines.debit - lines.credit
                        ELSE 0
                    END
                ), 0) as profit
            ")
            ->value('profit');

        $profitLoss = round((float) $profitLoss, 2);

        $assets = $balances->where('type', 'asset')->values();
        $liabilities = $balances->where('type', 'liability')->values();
        $equityAccounts = $balances->where('type', 'equity')->values();

        $totalAssets = round($assets->sum('balance'), 2);
        $totalLiabilities = round($liabilities->sum('balance'), 2);
        $postedEquity = round($equityAccounts->sum('balance'), 2);
        $totalEquity = round($postedEquity + $profitLoss, 2);

        $totalLiabilitiesAndEquity = round(
            $totalLiabilities + $totalEquity,
            2
        );

        return response()->json([
            'as_of' => $date,

            'assets' => [
                'accounts' => $assets,
                'total' => $totalAssets,
            ],

            'liabilities' => [
                'accounts' => $liabilities,
                'total' => $totalLiabilities,
            ],

            'equity' => [
                'accounts' => $equityAccounts,
                'current_year_profit_loss' => $profitLoss,
                'total' => $totalEquity,
            ],

            'total_assets' => $totalAssets,
            'total_liabilities_and_equity' => $totalLiabilitiesAndEquity,
            'balance_difference' => round(
                $totalAssets - $totalLiabilitiesAndEquity,
                2
            ),
            'is_balanced' => abs(
                $totalAssets - $totalLiabilitiesAndEquity
            ) < 0.01,

            'generated_at' => now(),
        ]);
    }
}
