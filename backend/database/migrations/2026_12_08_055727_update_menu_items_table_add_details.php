<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            $table->decimal('buying_price', 10, 2)->default(0)->after('price');
            $table->integer('quantity')->default(0)->after('buying_price');
            $table->string('unit')->default('pcs')->after('quantity');
            $table->string('barcode')->nullable()->unique()->after('unit');
            $table->text('details')->nullable()->after('barcode');
            $table->string('image_path')->nullable()->after('details');
        });
    }

    public function down(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            $table->dropColumn(['buying_price', 'quantity', 'unit', 'barcode', 'details', 'image_path']);
        });
    }
};
