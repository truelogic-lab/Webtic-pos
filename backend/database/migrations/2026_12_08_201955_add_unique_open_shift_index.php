<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // PostgreSQL partial unique index: only one open register per user
        DB::statement('CREATE UNIQUE INDEX unique_open_register_per_user 
            ON registers (user_id) 
            WHERE status = \'open\'');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS unique_open_register_per_user');
    }
};
