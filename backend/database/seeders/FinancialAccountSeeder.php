<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class FinancialAccountSeeder extends Seeder
{
    public function run(): void
    {
        // Ensure the system chart of accounts exists.
        $this->call(ChartOfAccountsSeeder::class);

        DB::transaction(function () {
            // Do not create another default account if an active cash
            // financial account already exists.
            $activeCash = DB::table('financial_accounts')
                ->where('account_type', 'cash')
                ->where('is_active', true)
                ->exists();

            if ($activeCash) {
                $this->command?->info(
                    'An active cash financial account already exists. No duplicate created.'
                );
                return;
            }

            $cashParent = DB::table('chart_of_accounts')
                ->where('code', '1110')
                ->where('is_active', true)
                ->first();

            if (!$cashParent) {
                throw new RuntimeException(
                    'Cash on Hand ledger account 1110 is missing or inactive.'
                );
            }

            // Generate a unique child ledger code under Cash on Hand.
            $prefix = '1110-';

            $existingCodes = DB::table('chart_of_accounts')
                ->where('code', 'like', $prefix . '%')
                ->pluck('code');

            $next = 1;

            foreach ($existingCodes as $code) {
                $suffix = substr($code, strlen($prefix));

                if (ctype_digit($suffix)) {
                    $next = max($next, ((int) $suffix) + 1);
                }
            }

            $ledgerCode = $prefix . str_pad(
                (string) $next,
                4,
                '0',
                STR_PAD_LEFT
            );

            $now = now();

            $ledgerId = DB::table('chart_of_accounts')->insertGetId([
                'parent_id' => $cashParent->id,
                'code' => $ledgerCode,
                'name' => 'Cash Drawer',
                'type' => 'asset',
                'subtype' => 'current_asset',
                'normal_balance' => 'debit',
                'is_system' => true,
                'is_control' => false,
                'is_active' => true,
                'description' => 'Default POS cash drawer financial account',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('financial_accounts')->insert([
                'account_id' => $ledgerId,
                'account_type' => 'cash',
                'name' => 'Cash Drawer',
                'institution' => null,
                'account_reference' => null,
                'allow_overdraft' => false,
                'overdraft_limit' => 0,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $this->command?->info(
                "Created active Cash Drawer financial account (ledger {$ledgerCode})."
            );
        });
    }
}
