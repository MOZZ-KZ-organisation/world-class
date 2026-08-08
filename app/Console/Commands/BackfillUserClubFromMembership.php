<?php

namespace App\Console\Commands;

use App\Models\Club;
use App\Models\User;
use App\Services\OneCService;
use Illuminate\Console\Command;

/**
 * Разовая команда: проставляет users.club_id по клубу АКТИВНОЙ клубной
 * карты пользователя. Источник данных — 1С (membershipList), локально
 * этой информации нет, поэтому чистым SQL не сделать — идём в 1С по
 * каждому пользователю с уже сохранённым one_c_token.
 *
 * Пользователей без one_c_token (не проходили полный вход после наших
 * фиксов авторизации) и без активной карты — пропускает, club_id остаётся null.
 */
class BackfillUserClubFromMembership extends Command
{
    protected $signature = 'users:backfill-club {--only-empty : Только для юзеров без club_id}';

    protected $description = 'Проставляет club_id существующим пользователям по клубу их активной клубной карты в 1С';

    public function handle(OneCService $oneC): int
    {
        $clubsByUid = Club::whereNotNull('onec_uid')->pluck('id', 'onec_uid');

        $query = User::whereNotNull('one_c_token');
        if ($this->option('only-empty')) {
            $query->whereNull('club_id');
        }
        $users = $query->get();

        $updated = 0;
        $skipped = 0;
        $bar = $this->output->createProgressBar($users->count());
        $bar->start();

        foreach ($users as $user) {
            $memberships = $oneC->membershipList($user->one_c_token);

            // 1С на ошибку отдаёт объект {"result":...,"description":...},
            // а не список абонементов — это не абонемент, пропускаем.
            if (empty($memberships) || isset($memberships['result']) || isset($memberships['error'])) {
                $skipped++;
                $bar->advance();
                usleep(150000);
                continue;
            }

            $active = collect($memberships)->firstWhere('status', 'active')
                ?? collect($memberships)->first();

            $gymUid = is_array($active) ? ($active['gymList'][0]['uid'] ?? null) : null;

            if ($gymUid && $clubsByUid->has($gymUid)) {
                $user->update(['club_id' => $clubsByUid[$gymUid]]);
                $updated++;
            } else {
                $skipped++;
            }

            $bar->advance();
            usleep(150000); // не долбим 1С без пауз
        }

        $bar->finish();
        $this->newLine();
        $this->info("Обновлено: {$updated}. Пропущено (нет активной карты / клуб не сматчился): {$skipped}. Всего проверено: {$users->count()}.");

        return self::SUCCESS;
    }
}