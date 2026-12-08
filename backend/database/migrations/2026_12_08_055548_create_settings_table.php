<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('company_name')->default('Webtic Restaurant');
            $table->string('phone')->default('+254 700 000 000');
            $table->string('address')->default('123 Kenyatta Avenue, Nairobi');
            $table->string('logo_path')->nullable();
            $table->string('receipt_footer')->default('Thank you for dining with us!');
            $table->decimal('tax_rate', 5, 2)->default(16);
            $table->boolean('mpesa_enabled')->default(true);
            $table->boolean('cash_enabled')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
