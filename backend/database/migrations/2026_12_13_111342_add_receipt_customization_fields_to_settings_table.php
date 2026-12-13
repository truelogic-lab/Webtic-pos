<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->text('receipt_header')->nullable();
            $table->boolean('receipt_show_logo')->default(true);
            $table->boolean('receipt_show_business_info')->default(true);
            $table->boolean('receipt_show_qr')->default(false);
            $table->text('receipt_qr_content')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn([
                'receipt_header',
                'receipt_show_logo',
                'receipt_show_business_info',
                'receipt_show_qr',
                'receipt_qr_content',
            ]);
        });
    }
};
