<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('financial_accounts', 'overdraft_account_id')) {
            Schema::table('financial_accounts', function (Blueprint $table) {
                $table->foreignId('overdraft_account_id')
                    ->nullable()
                    ->constrained('chart_of_accounts')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('financial_accounts', 'overdraft_account_id')) {
            Schema::table('financial_accounts', function (Blueprint $table) {
                $table->dropColumn('overdraft_account_id');
            });
        }
    }
};
