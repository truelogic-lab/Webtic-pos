<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_transactions', function (Blueprint $table) {
            $table->id();

            $table->string('reference', 60)->unique();

            $table->enum('type', [
                'sale',
                'transfer',
                'owner_equity',
                'journal_entry',
            ]);

            $table->date('entry_date');
            $table->string('description', 255);
            $table->decimal('amount', 15, 2);

            $table->foreignId('financial_account_id')
                ->nullable()
                ->constrained('financial_accounts')
                ->restrictOnDelete();

            $table->foreignId('destination_financial_account_id')
                ->nullable()
                ->constrained('financial_accounts')
                ->restrictOnDelete();

            $table->foreignId('equity_account_id')
                ->nullable()
                ->constrained('chart_of_accounts')
                ->restrictOnDelete();

            $table->foreignId('journal_entry_id')
                ->nullable()
                ->constrained('journal_entries')
                ->restrictOnDelete();

            $table->string('equity_type', 30)->nullable();
            $table->text('notes')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['type', 'entry_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_transactions');
    }
};
