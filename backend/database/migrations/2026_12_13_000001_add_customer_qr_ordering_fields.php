<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('customer_name', 120)->nullable()->after('user_id');
            $table->string('order_source', 20)->default('pos')->after('customer_name');
            $table->string('customer_order_status', 20)->nullable()->after('order_source');

            $table->foreignId('user_id')->nullable()->change();
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->string('public_order_token', 64)->nullable()->unique();
        });

        Schema::table('restaurant_tables', function (Blueprint $table) {
            $table->string('order_token', 64)->nullable()->unique();
        });

        $setting = DB::table('settings')->first();

        if ($setting && empty($setting->public_order_token)) {
            DB::table('settings')
                ->where('id', $setting->id)
                ->update([
                    'public_order_token' => Str::random(48),
                ]);
        }

        DB::table('restaurant_tables')
            ->whereNull('order_token')
            ->get()
            ->each(function ($table) {
                DB::table('restaurant_tables')
                    ->where('id', $table->id)
                    ->update([
                        'order_token' => Str::random(48),
                    ]);
            });
    }

    public function down(): void
    {
        Schema::table('restaurant_tables', function (Blueprint $table) {
            $table->dropUnique(['order_token']);
            $table->dropColumn('order_token');
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->dropUnique(['public_order_token']);
            $table->dropColumn('public_order_token');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'customer_name',
                'order_source',
                'customer_order_status',
            ]);

            $table->foreignId('user_id')->nullable(false)->change();
        });
    }
};
