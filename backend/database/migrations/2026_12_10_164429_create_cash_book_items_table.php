<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_book_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_book_entry_id')
                ->constrained('cash_book_entries')
                ->cascadeOnDelete();

            $table->string('item_name');
            $table->decimal('quantity', 12, 3);
            $table->string('unit', 50);
            $table->decimal('rate', 12, 2);
            $table->decimal('line_total', 12, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_book_items');
    }
};
