<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $parentId = DB::table('chart_of_accounts')
            ->where('code', '3000')
            ->value('id');

        if (!$parentId) {
            throw new RuntimeException(
                'Equity parent account 3000 was not found.'
            );
        }

        DB::table('chart_of_accounts')->updateOrInsert(
            ['code' => '3900'],
            [
                'parent_id' => $parentId,
                'name' => 'Opening Balance Equity',
                'type' => 'equity',
                'subtype' => 'equity',
                'normal_balance' => 'credit',
                'is_system' => true,
                'is_control' => false,
                'is_active' => true,
                'description' => 'Offset account for initial financial account balances.',
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        $accountId = DB::table('chart_of_accounts')
            ->where('code', '3900')
            ->value('id');

        if (!$accountId) {
            return;
        }

        $used = DB::table('journal_entry_lines')
            ->where('account_id', $accountId)
            ->exists();

        if (!$used) {
            DB::table('chart_of_accounts')
                ->where('id', $accountId)
                ->delete();
        }
    }
};
