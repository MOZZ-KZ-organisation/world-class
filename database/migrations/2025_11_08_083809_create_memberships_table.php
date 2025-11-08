<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('memberships', function (Blueprint $table) {
            $table->id();
            $table->uuid('membership_uid')->unique();
            $table->uuid('onec_gym_id');
            $table->string('name');
            $table->string('short_description')->nullable();
            $table->text('description')->nullable();
            $table->string('payment_type')->nullable();
            $table->integer('service_quantity')->nullable();
            $table->integer('freezing')->nullable();
            $table->integer('price');
            $table->integer('duration')->nullable();
            $table->integer('amount')->nullable(); 
            $table->json('tag_list')->nullable(); 
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('memberships');
    }
};
