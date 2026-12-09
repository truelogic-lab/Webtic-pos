<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restaurant_tables', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g., Table 01
            $table->integer('capacity')->default(4);
            $table->string('status')->default('available'); // available, occupied
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('restaurant_tables'); }
};
