<?php

namespace Database\Seeders;

use App\Models\Hall;
use App\Models\Instructor;
use App\Models\News;
use App\Models\NewsImage;
use App\Models\Schedule;
use App\Models\Club;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $news1 = News::create([
            'title' => 'Открытие нового фитнес-зала',
            'body' => 'Сегодня состоялось торжественное открытие нового фитнес-зала в нашем комплексе.',
            'tags' => ['фитнес', 'зал', 'открытие'],
            'views' => 120,
        ]);
        NewsImage::create([
            'news_id' => $news1->id,
            'path' => 'fitness_opening_1.jpg',
        ]);
        NewsImage::create([
            'news_id' => $news1->id,
            'path' => 'fitness_opening_2.jpg',
        ]);
        News::create([
            'title' => 'Видео-тур по нашему спортивному комплексу',
            'body' => 'Посмотрите краткий видео-тур по нашему залу, оборудованному современными тренажёрами.',
            'video' => 'video_tour.mp4',
            'has_video' => true,
            'tags' => ['видео', 'тур', 'спорт'],
            'views' => 85,
        ]);
        $hall1 = Hall::create(['name' => 'Зал №1']);
        $hall2 = Hall::create(['name' => 'Бассейн']);
        $instructor1 = Instructor::create([
            'name' => 'Айгүл Садыкова',
            'photo' => 'aigul.jpg',
            'position' => 'Фитнес-инструктор',
            'description' => 'Специалист по функциональным тренировкам и питанию.',
        ]);
        $instructor2 = Instructor::create([
            'name' => 'Ерлан Жумабаев',
            'photo' => 'yerlan.jpg',
            'position' => 'Йога-тренер',
            'description' => 'Сертифицированный тренер по хатха-йоге с 10-летним стажем.',
        ]);
        Schedule::create([
            'title' => 'Утренняя йога',
            'description' => 'Расслабляющая утренняя йога для начинающих.',
            'instructor_id' => $instructor2->id,
            'hall_id' => $hall1->id,
            'date' => now()->toDateString(),
            'start_time' => '08:00:00',
            'duration' => 40,
        ]);
        Schedule::create([
            'title' => 'Интенсивный фитнес',
            'description' => 'Тренировка на выносливость и силу.',
            'instructor_id' => $instructor1->id,
            'hall_id' => $hall2->id,
            'date' => now()->addDay()->toDateString(),
            'start_time' => '09:00:00',
            'duration' => 45,
        ]);
        Club::create([
            'name' => 'Fitness Club Astana',
            'city' => 'Астана',
            'address' => 'ул. Кунаева, 12',
            'icon' => 'clubs/astana.png',
        ]);

        Club::create([
            'name' => 'Sport Life Almaty',
            'city' => 'Алматы',
            'address' => 'пр. Абая, 45',
            'icon' => 'clubs/almaty.png',
        ]);
    }
}
