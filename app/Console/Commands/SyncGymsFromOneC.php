<?php

namespace App\Console\Commands;

use App\Models\Club;
use App\Models\Membership;
use App\Services\OneCService;
use Illuminate\Console\Command;

class SyncGymsFromOneC extends Command
{
    protected $signature = 'sync:gyms';
    protected $description = 'Synchronize gyms from 1C and store/update them in DB';

    public function handle(OneCService $oneC)
    {
        $authKey = env('DEFAULT_AUTH_KEY');
        if (!$authKey) {
            $this->error('DEFAULT_AUTH_KEY not set in .env');
            return Command::FAILURE;
        }
        $payload = [
            "chain" => (int) env('ONEC_CHAIN_CODE', 261),
            "type" => "gym"
        ];
        $gyms = $oneC->sendRequest('gymList', $payload, $authKey);
        if (!is_array($gyms)) {
            $this->error('1C gyms returned not array');
            return Command::FAILURE;
        }
        foreach ($gyms as $gym) {
            Club::updateOrCreate(
                ['onec_uid' => $gym['gymId']],
                [
                    'name'           => $gym['name'] ?? '',
                    'address'        => $gym['address'] ?? null,
                    'phone'          => $gym['phone'] ?? null,
                    'weekdays_time'  => $gym['weekdaysTime'] ?? null,
                    'holidays_time'  => $gym['holidaysTime'] ?? null,
                    'icon'           => $gym['photo'] ?? null,
                    'coords'         => $gym['coords'] ?? null,
                ]
            );
        }
        $this->info('Gyms synced successfully');
        foreach ($gyms as $gym) {
            $payloadMemberships = [
                'gymId' => $gym['gymId'],
                'customerType' => 'self'
            ];
            $memberships = $oneC->sendRequest('membershipPriceList', $payloadMemberships, $authKey);
            if (!is_array($memberships)) {
                $this->warn("Memberships for gym {$gym['name']} ({$gym['gymId']}) not returned");
                continue;
            }
            foreach ($memberships as $item) {
                Membership::updateOrCreate(
                    [
                        'membership_uid' =>  $item['uid']
                    ],
                    [
                        'uid_description'   => $item['uidDescription'],
                        'onec_gym_id'       => $gym['gymId'],
                        'name'              => $item['name'] ?? 'Без имени',
                        'short_description' => $item['shortDescription'] ?? null,
                        'description'       => $item['description'] ?? null,
                        'payment_type'      => $item['paymentType'] ?? null,
                        'service_quantity'  => $item['serviceQuantity'] ?? null,
                        'freezing'          => $item['freezing'] ?? null,
                        'price'             => $item['price'] ?? 0,
                        'duration'          => $item['duration'] ?? null,
                        'amount'            => $item['amount'] ?? 0,
                        'tag_list'          => $item['tagList'] ?? [],
                    ]
                );
            }
            $this->info("Memberships for gym {$gym['name']} synced");
        }
        $this->info('All memberships synced successfully');
        return Command::SUCCESS;
    }
}