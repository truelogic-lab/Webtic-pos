<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->boolean('tax_inclusive')->default(true);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->boolean('tax_inclusive')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('tax_inclusive');
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn('tax_inclusive');
        });
    }
};
