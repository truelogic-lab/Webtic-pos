<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('read_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('notification_id')->unique();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('read_notifications'); }
};
