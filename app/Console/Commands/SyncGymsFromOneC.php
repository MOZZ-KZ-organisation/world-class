<?php

namespace App\Console\Commands;

use App\Models\Club;
use App\Services\OneCService;
use Illuminate\Console\Command;

class SyncGymsFromOneC extends Command
{
    protected $signature = 'sync:gyms';
    protected $description = 'Synchronize gyms from 1C and store/update them in DB';

    public function handle(OneCService $oneC)
    {
        $authKey = env('DEFAULT_AUTH_KEY');
        if(!$authKey){
            $this->error('DEFAULT_AUTH_KEY not set in .env');
            return Command::FAILURE;
        }
        $payload = [
            "chain" => (int) env('ONEC_CHAIN_CODE', 261),
            "type" => "gym"
        ];
        $items = $oneC->sendRequest('gymList', $payload, $authKey);
        if (!is_array($items)) {
            $this->error('1C returned not array');
            return Command::FAILURE;
        }
        foreach ($items as $item) {
            Club::updateOrCreate(
                ['onec_uid' => $item['gymId']],
                [
                    'name'           => $item['name'] ?? '',
                    'address'        => $item['address'] ?? null,
                    'phone'          => $item['phone'] ?? null,
                    'weekdays_time'  => $item['weekdaysTime'] ?? null,
                    'holidays_time'  => $item['holidaysTime'] ?? null,
                    'icon'          => $item['photo'] ?? null,
                    'coords'         => $item['coords'] ?? null,
                ]
            );
        }
        $this->info('Gyms synced successfully');
        return Command::SUCCESS;
    }
}