<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * users.club_id используется в коде (User::$fillable, AuthController,
 * ScheduleController...), но миграции для него в репозитории не было —
 * колонка появилась на проде вручную. Эта миграция добавляет её только
 * если её ещё нет, поэтому на проде она ничего не меняет, а на чистой
 * базе (локально, CI) схема становится полной.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('users', 'club_id')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('club_id')->nullable()->constrained('clubs')->nullOnDelete();
        });
    }

    public function down(): void
    {
        // Намеренно пусто: колонка может принадлежать более ранней, ручной схеме.
    }
};
