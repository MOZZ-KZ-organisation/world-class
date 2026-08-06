<?php

namespace App\Console\Commands;

use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GenerateRecurringScheduleOccurrences extends Command
{
    protected $signature = 'schedules:generate-recurring';

    protected $description = 'Материализует реальные записи занятий для повторяющихся серий (is_recurring) на N недель вперёд';

    public function handle(): int
    {
        $horizon = Carbon::today()->addWeeks(self::horizonWeeks());

        $series = Schedule::where('is_recurring', true)->get();
        $created = 0;
        foreach ($series as $master) {
            $created += self::generateForSeries($master, $horizon);
        }

        $this->info("Серий: {$series->count()}, создано новых занятий: {$created}");

        return self::SUCCESS;
    }

    public static function horizonWeeks(): int
    {
        return (int) env('SCHEDULE_RECURRING_HORIZON_WEEKS', 2);
    }

    /**
     * Досоздаёт реальные строки schedules для одной серии вплоть до $horizon
     * (не трогая уже существующие/отредактированные недели). Безопасно
     * вызывать повторно — дублей не создаёт.
     */
    public static function generateForSeries(Schedule $master, Carbon $horizon): int
    {
        $lastDate = Schedule::query()
            ->where(function ($q) use ($master) {
                $q->where('id', $master->id)->orWhere('recurrence_source_id', $master->id);
            })
            ->max('date');
        $cursor = $lastDate ? Carbon::parse($lastDate) : Carbon::parse($master->date);

        $created = 0;
        $next = $cursor->copy()->addDays(7);
        while ($next->lte($horizon)) {
            $exists = Schedule::query()
                ->where('recurrence_source_id', $master->id)
                ->whereDate('date', $next->toDateString())
                ->exists();

            if (!$exists) {
                Schedule::create([
                    'club_id'               => $master->club_id,
                    'title'                 => $master->title,
                    'description'           => $master->description,
                    'instructor_id'         => $master->instructor_id,
                    'hall_id'               => $master->hall_id,
                    'date'                  => $next->toDateString(),
                    'start_time'            => $master->start_time,
                    'duration'              => $master->duration,
                    'capacity'              => $master->capacity,
                    'booked_count'          => 0,
                    'recurrence_source_id'  => $master->id,
                    'is_recurring'          => false,
                    'is_cancelled'          => false,
                ]);
                $created++;
            }

            $next->addDays(7);
        }

        return $created;
    }
}
