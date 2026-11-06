<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            // all — всем, club — пользователям клуба club_id, users — выбранным (см. notification_user)
            $table->string('audience', 16)->default('all')->after('club_id');
            $table->string('status', 16)->default('pending')->after('body');
            $table->timestamp('sent_at')->nullable()->after('status');
            $table->unsignedInteger('devices_count')->default(0)->after('sent_at');
            $table->unsignedInteger('success_count')->default(0)->after('devices_count');
            $table->unsignedInteger('failure_count')->default(0)->after('success_count');
        });

        // Раньше "клубное" уведомление = заполненный club_id. Сохраняем смысл.
        DB::table('notifications')->whereNotNull('club_id')->update(['audience' => 'club']);
        // Старые записи пушей не отправляли — не считаем их "ожидающими".
        DB::table('notifications')->update(['status' => 'sent']);

        Schema::create('notification_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notification_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unique(['notification_id', 'user_id']);
            $table->index('user_id');
        });

        // BREAD "notifications" живёт в БД (в сидерах его нет): подключаем
        // наш контроллер, если запись уже есть.
        if (Schema::hasTable('data_types')) {
            DB::table('data_types')->where('slug', 'notifications')->update([
                'controller' => 'App\\Http\\Controllers\\VoyagerNotificationController',
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_user');

        Schema::table('notifications', function (Blueprint $table) {
            $table->dropColumn(['audience', 'status', 'sent_at', 'devices_count', 'success_count', 'failure_count']);
        });
    }
};
