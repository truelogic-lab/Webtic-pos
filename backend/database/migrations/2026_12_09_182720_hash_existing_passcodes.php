<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    public function up(): void
    {
        // Hash every existing plain-text passcode
        $users = DB::table('users')->whereNotNull('passcode')->get();
        foreach ($users as $user) {
            // Skip if it's already hashed (bcrypt starts with $2y$)
            if (str_starts_with($user->passcode, '$2y$')) {
                continue;
            }
            DB::table('users')->where('id', $user->id)->update([
                'passcode' => Hash::make($user->passcode),
            ]);
        }
    }

    public function down(): void
    {
        // Cannot reverse hashing
    }
};
