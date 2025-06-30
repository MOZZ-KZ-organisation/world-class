<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('club_user', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique();
            $table->unsignedBigInteger('club_id');
            $table->string('full_name')->nullable();
            $table->string('phone')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'club_id']); 
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('club_user');
    }
};
