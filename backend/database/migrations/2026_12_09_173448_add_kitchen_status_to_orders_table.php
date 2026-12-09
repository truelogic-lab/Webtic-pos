<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Change status to support: pending, completed, cancelled
            // (Currently it's hardcoded to 'completed' upon creation)
            $table->string('kitchen_status')->default('pending')->after('status');
        });
    }
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('kitchen_status');
        });
    }
};
