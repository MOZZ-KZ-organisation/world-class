<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('club_user', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'club_id']);
            $table->dropColumn('club_id');
            $table->string('onec_club_uid')->index()->after('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('club_user', function (Blueprint $table) {
            $table->dropColumn('onec_club_uid');
            $table->unsignedBigInteger('club_id')->after('user_id');
            $table->unique(['user_id', 'club_id']);
        });
    }
};
