<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OneCService
{
    protected string $baseUrl = 'https://solutions.worldclass.ru/API/hs/external';

    /**
     * Список секций, доступных устройству после registerDevice.
     * Взято из присланной 1С-инструкции.
     */
    protected const AVAILABLE_SECTIONS = [
        'balance', 'bonus', 'membershipInfo', 'packageInfo', 'financialHistory',
        'rentedLockerList', 'support', 'paymentPackage', 'fitness', 'spa',
        'employees', 'forChildren', 'journal', 'personalBooking', 'nearestService',
        'gymList', 'podcast',
    ];

    protected function headers(string $request, ?string $authKey = null): array
    {
        $headers = [
			'Host' => 'solutions.worldclass.ru',
			'Content-Type' => 'application/json',
			'request' => $request,
			'language' => 'ru',
			'brand' => 'WorldClass',
			'chain' => (string) env('ONEC_CHAIN_CODE', 261),
		];
        if ($authKey) {
            $headers['auth-key'] = $authKey;
        }
        return $headers;
    }

    /**
     * Шаг 1 по инструкции 1С: регистрируем "устройство" и получаем
     * ЛИЧНЫЙ токен для этой попытки входа/регистрации.
     *
     * ВАЖНО: этот токен нужно передавать дальше и в signIn(), и в confirmPhone()
     * для ОДНОЙ и той же попытки авторизации. Нельзя использовать общий
     * DEFAULT_AUTH_KEY ("токен Холдинга") для signIn/confirmPhone — именно
     * из-за этого 1С привязывает всех новых пользователей к одному и тому же
     * "главному" токену и потом путает профили между собой.
     */
    public function registerDevice(?string $userAgent = null): array
    {
        $timeStamp = now()->timestamp;
        $deviceLabel = $userAgent ?: ('server-' . $timeStamp . '-' . bin2hex(random_bytes(4)));

        $payload = [
            'appType'            => 'Customer',
            'appVersion'         => (int) env('ONEC_APP_VERSION', 101),
            'chainCode'          => (int) env('ONEC_CHAIN_CODE', 261),
            'deviceModel'        => $deviceLabel,
            'deviceToken'        => $deviceLabel,
            'systemType'         => 'Web',
            'systemVersion'      => '10',
            'availableSections'  => self::AVAILABLE_SECTIONS,
            'timeStamp'          => $timeStamp,
            'hash'               => $this->generateDeviceHash($timeStamp),
        ];

        $response = Http::withHeaders($this->headers('registerDevice', env('DEFAULT_AUTH_KEY')))
            ->post($this->baseUrl, $payload);

        if (!$response->successful() || !isset($response->json()['token'])) {
            Log::warning('1C registerDevice failed', [
                'http_status' => $response->status(),
                'payload'     => $payload,
                'response'    => $response->json() ?? $response->body(),
            ]);
        }

        return $response->json() ?? [];
    }

    /**
     * TODO(!!!): формула хеша для registerDevice в присланной инструкции НЕ указана
     * (виден только пример готовой строки, но не алгоритм её получения).
     * Нужно уточнить у интеграторов 1С, из чего именно считается hash
     * (обычно это что-то вроде sha256(chainCode + timeStamp + секретный ключ),
     * но это ДОГАДКА, не факт). Пока используем секрет из .env как заглушку —
     * без точной формулы registerDevice скорее всего будет отклоняться 1С.
     */
    protected function generateDeviceHash(int $timeStamp): string
    {
        return hash('sha256', env('ONEC_CHAIN_CODE', 261) . $timeStamp . env('ONEC_HASH_SECRET', ''));
    }

    public function signIn(array $data, string $deviceAuthKey): array
    {
		$data['chainCode'] = env('ONEC_CHAIN_CODE', 261);
        $response = Http::withHeaders($this->headers('signIn', $deviceAuthKey))
            ->post($this->baseUrl, $data);
        return $response->json();
    }

    public function confirmPhone(array $data, string $deviceAuthKey): array
    {
        $response = Http::withHeaders($this->headers('confirmPhone', $deviceAuthKey))
            ->post($this->baseUrl, $data);
        return $response->json();
    }

    public function accountProfile(string $oneCToken): array
    {
        $response = Http::withHeaders(
                $this->headers('userProfile', $oneCToken)
            )->withBody('', 'application/json')
            ->post($this->baseUrl);
        return $response->json() ?? [];
    }

	public function sendRequest(string $requestName, array $payload, ?string $authKey = null): array
	{
		$response = Http::withHeaders($this->headers($requestName, $authKey ?? env('DEFAULT_AUTH_KEY')))
			->post($this->baseUrl, $payload);
		return $response->json();
	}

    public function changeProfile(array $data, string $oneCToken): array
    {
        $response = Http::withHeaders(
            $this->headers('changeProfile', $oneCToken)
        )->post($this->baseUrl, $data);
        return $response->json();
    }

    public function membershipList(string $oneCToken): array
    {
        $response = Http::withHeaders(
            $this->headers('membershipList', $oneCToken)
        )->post($this->baseUrl, [
            'customerType' => 'self'
        ]);
        return $response->json() ?? [];
    }

    public function freezeMembership(string $token, array $data)
    {
        return $this->sendRequest('membershipFreezing', $data);
    }

    // public function gymSchedule(array $gymList, string $startDate, string $endDate, array $filters = []): array
    // {
    //     $payload = array_merge([
    //         'gymList'   => $gymList,
    //         'startDate' => $startDate . 'T00:00:00',
    //         'endDate'   => $endDate . 'T23:59:59',
    //     ], $filters);
    //     $response = Http::withHeaders($this->headers('gymScheduleNew'))
    //         ->post($this->baseUrl, $payload);
 
    //     return $response->json() ?? [];
    // }
 
    // public function scheduleRegistration(string $docId, string $type, string $authKey): array
    // {
    //     $payload = [
    //         'docId' => $docId,
    //         'type'  => $type,
    //     ];
    //     $response = Http::withHeaders($this->headers('scheduleRegistration', $authKey))
    //         ->post($this->baseUrl, $payload);
 
    //     return $response->json() ?? [];
    // }
}