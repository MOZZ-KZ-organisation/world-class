<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('club_id')->nullable()
                ->constrained('clubs')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('instructor_id');
            $table->unsignedBigInteger('hall_id');
            $table->date('date');
            $table->time('start_time');
            $table->integer('duration');
            $table->unsignedInteger('capacity')->default(0);
            $table->unsignedInteger('booked_count')->default(0);
            // Запись — "серия": повторяется каждую неделю на том же дне
            // недели/времени, начиная с её собственной date, пока не выключат.
            $table->boolean('is_recurring')->default(false);
            // Если заполнено — эта запись является точечным исключением
            // (правкой или отменой) одной конкретной недели серии с id = recurrence_source_id.
            $table->unsignedBigInteger('recurrence_source_id')->nullable()->after('is_recurring');
            $table->foreign('recurrence_source_id')->references('id')->on('schedules')->onDelete('cascade');
            // Для исключений: true = эта неделя серии отменена (занятия не будет).
            $table->boolean('is_cancelled')->default(false)->after('recurrence_source_id');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedules');
    }
};
