<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registers', function (Blueprint $table) {
            $table->string('device_id')->default('device-01')->after('user_id');
        });

        // Drop the old per-user unique index
        try {
            \DB::statement('DROP INDEX IF EXISTS unique_open_register_per_user');
        } catch (\Exception $e) {}

        // New index: only one open shift per DEVICE (not per user)
        \DB::statement("CREATE UNIQUE INDEX unique_open_shift_per_device 
            ON registers (device_id) 
            WHERE status = 'open'");
    }

    public function down(): void
    {
        Schema::table('registers', function (Blueprint $table) {
            $table->dropColumn('device_id');
        });
        \DB::statement('DROP INDEX IF EXISTS unique_open_shift_per_device');
    }
};
