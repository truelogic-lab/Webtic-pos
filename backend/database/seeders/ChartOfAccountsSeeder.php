<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ChartOfAccountsSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $accounts = [
                // ASSETS
                ['1000', 'Assets', 'asset', null, 'debit', null],
                ['1100', 'Current Assets', 'asset', 'current_asset', 'debit', '1000'],
                ['1110', 'Cash on Hand', 'asset', 'current_asset', 'debit', '1100'],
                ['1120', 'M-Pesa Balance', 'asset', 'current_asset', 'debit', '1100'],
                ['1130', 'Bank Accounts', 'asset', 'current_asset', 'debit', '1100'],
                ['1140', 'Accounts Receivable', 'asset', 'current_asset', 'debit', '1100'],
                ['1150', 'Inventory', 'asset', 'current_asset', 'debit', '1100'],
                ['1160', 'Prepaid Expenses', 'asset', 'current_asset', 'debit', '1100'],
                ['1170', 'Other Current Assets', 'asset', 'current_asset', 'debit', '1100'],

                ['1200', 'Non-Current Assets', 'asset', 'non_current_asset', 'debit', '1000'],
                ['1210', 'Land', 'asset', 'non_current_asset', 'debit', '1200'],
                ['1220', 'Buildings', 'asset', 'non_current_asset', 'debit', '1200'],
                ['1230', 'Furniture and Fixtures', 'asset', 'non_current_asset', 'debit', '1200'],
                ['1240', 'Computers and POS Equipment', 'asset', 'non_current_asset', 'debit', '1200'],
                ['1250', 'Vehicles', 'asset', 'non_current_asset', 'debit', '1200'],
                ['1260', 'Machinery and Equipment', 'asset', 'non_current_asset', 'debit', '1200'],
                ['1270', 'Accumulated Depreciation', 'asset', 'non_current_asset', 'credit', '1200'],
                ['1280', 'Intangible Assets', 'asset', 'non_current_asset', 'debit', '1200'],

                // LIABILITIES
                ['2000', 'Liabilities', 'liability', null, 'credit', null],
                ['2100', 'Current Liabilities', 'liability', 'current_liability', 'credit', '2000'],
                ['2110', 'Accounts Payable', 'liability', 'current_liability', 'credit', '2100'],
                ['2120', 'Bank Overdrafts', 'liability', 'current_liability', 'credit', '2100'],
                ['2130', 'Short-Term Loans', 'liability', 'current_liability', 'credit', '2100'],
                ['2140', 'VAT and Tax Payable', 'liability', 'current_liability', 'credit', '2100'],
                ['2150', 'Salaries Payable', 'liability', 'current_liability', 'credit', '2100'],
                ['2160', 'Customer Deposits', 'liability', 'current_liability', 'credit', '2100'],
                ['2170', 'Accrued Expenses', 'liability', 'current_liability', 'credit', '2100'],
                ['2180', 'Current Portion of Long-Term Loans', 'liability', 'current_liability', 'credit', '2100'],

                ['2200', 'Non-Current Liabilities', 'liability', 'non_current_liability', 'credit', '2000'],
                ['2210', 'Long-Term Bank Loans', 'liability', 'non_current_liability', 'credit', '2200'],
                ['2220', 'Other Long-Term Loans', 'liability', 'non_current_liability', 'credit', '2200'],
                ['2230', 'Lease Liabilities', 'liability', 'non_current_liability', 'credit', '2200'],

                // EQUITY
                ['3000', 'Equity', 'equity', 'equity', 'credit', null],
                ['3100', 'Owner Capital', 'equity', 'equity', 'credit', '3000'],
                ['3200', 'Additional Capital', 'equity', 'equity', 'credit', '3000'],
                ['3300', 'Retained Earnings', 'equity', 'equity', 'credit', '3000'],
                ['3400', 'Current Year Profit or Loss', 'equity', 'equity', 'credit', '3000'],
                ['3500', 'Owner Drawings', 'equity', 'equity', 'debit', '3000'],
                ['3600', 'Reserves', 'equity', 'equity', 'credit', '3000'],

                // REVENUE
                ['4000', 'Revenue', 'revenue', 'operating_revenue', 'credit', null],
                ['4100', 'Sales Revenue', 'revenue', 'operating_revenue', 'credit', '4000'],
                ['4200', 'Sales Returns and Discounts', 'revenue', 'operating_revenue', 'debit', '4000'],
                ['4300', 'Other Revenue', 'revenue', 'other_revenue', 'credit', '4000'],

                // COST OF SALES
                ['5000', 'Cost of Sales', 'expense', 'cost_of_sales', 'debit', null],
                ['5100', 'Cost of Goods Sold', 'expense', 'cost_of_sales', 'debit', '5000'],

                // OPERATING EXPENSES
                ['6000', 'Operating Expenses', 'expense', 'operating_expense', 'debit', null],
                ['6100', 'Rent Expense', 'expense', 'operating_expense', 'debit', '6000'],
                ['6200', 'Salaries and Wages', 'expense', 'operating_expense', 'debit', '6000'],
                ['6300', 'Utilities', 'expense', 'operating_expense', 'debit', '6000'],
                ['6400', 'Transport and Delivery', 'expense', 'operating_expense', 'debit', '6000'],
                ['6500', 'Marketing and Advertising', 'expense', 'operating_expense', 'debit', '6000'],
                ['6600', 'Repairs and Maintenance', 'expense', 'operating_expense', 'debit', '6000'],
                ['6700', 'Internet and Communication', 'expense', 'operating_expense', 'debit', '6000'],
                ['6800', 'Depreciation Expense', 'expense', 'operating_expense', 'debit', '6000'],
                ['6900', 'Other Operating Expenses', 'expense', 'operating_expense', 'debit', '6000'],

                ['7000', 'Other Expenses', 'expense', 'other_expense', 'debit', null],
                ['7100', 'Bank Charges', 'expense', 'other_expense', 'debit', '7000'],
                ['7200', 'Interest Expense', 'expense', 'other_expense', 'debit', '7000'],
                ['7300', 'Income Tax Expense', 'expense', 'other_expense', 'debit', '7000'],
            ];

            $ids = [];

            foreach ($accounts as $account) {
                [$code, $name, $type, $subtype, $normalBalance, $parentCode] = $account;

                $ids[$code] = DB::table('chart_of_accounts')
                    ->where('code', $code)
                    ->value('id');
            }

            foreach ($accounts as $account) {
                [$code, $name, $type, $subtype, $normalBalance, $parentCode] = $account;

                $parentId = $parentCode
                    ? DB::table('chart_of_accounts')->where('code', $parentCode)->value('id')
                    : null;

                DB::table('chart_of_accounts')->updateOrInsert(
                    ['code' => $code],
                    [
                        'parent_id' => $parentId,
                        'name' => $name,
                        'type' => $type,
                        'subtype' => $subtype,
                        'normal_balance' => $normalBalance,
                        'is_system' => true,
                        'is_control' => in_array($code, [
                            '1110', '1120', '1130', '1140', '1150',
                            '2110', '2120', '2140'
                        ]),
                        'is_active' => true,
                        'description' => 'System accounting account',
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        });
    }
}

