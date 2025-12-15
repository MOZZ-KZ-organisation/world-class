<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locker_price_documents', function (Blueprint $table) {
            $table->id();
            $table->string('onec_club_uid')->index();
            $table->string('file_path'); 
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locker_price_documents');
    }
};
