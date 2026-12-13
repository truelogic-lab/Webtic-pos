<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();

            $table->string('customer_name', 120)->nullable();
            $table->string('order_source', 20)->default('pos');
            $table->string('customer_order_status', 30)->nullable();
            $table->string('idempotency_key', 100)->nullable()->unique();
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->string('public_order_token', 100)->nullable()->unique();
        });

        Schema::table('restaurant_tables', function (Blueprint $table) {
            $table->string('order_token', 100)->nullable()->unique();
        });

        DB::table('settings')
            ->whereNull('public_order_token')
            ->orderBy('id')
            ->chunkById(100, function ($settings) {
                foreach ($settings as $setting) {
                    DB::table('settings')
                        ->where('id', $setting->id)
                        ->whereNull('public_order_token')
                        ->update([
                            'public_order_token' => Str::random(64),
                        ]);
                }
            });

        DB::table('restaurant_tables')
            ->whereNull('order_token')
            ->orderBy('id')
            ->chunkById(100, function ($tables) {
                foreach ($tables as $table) {
                    DB::table('restaurant_tables')
                        ->where('id', $table->id)
                        ->whereNull('order_token')
                        ->update([
                            'order_token' => Str::random(64),
                        ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['idempotency_key']);
            $table->dropColumn([
                'customer_name',
                'order_source',
                'customer_order_status',
                'idempotency_key',
            ]);
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->dropUnique(['public_order_token']);
            $table->dropColumn('public_order_token');
        });

        Schema::table('restaurant_tables', function (Blueprint $table) {
            $table->dropUnique(['order_token']);
            $table->dropColumn('order_token');
        });

        // Keep user_id nullable because guest orders may already exist.
    }
};
