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
     * Общий враппер: шлёт запрос в 1С и ВСЕГДА логирует запрос+ответ
     * (не только при ошибке), чтобы не гадать вслепую в следующий раз.
     */
    protected function post(string $requestName, array $payload = [], ?string $authKey = null)
    {
        $headers = $this->headers($requestName, $authKey);
        $response = Http::withHeaders($headers)->post($this->baseUrl, $payload);

        Log::info("1C {$requestName} call", [
            'request_headers' => $headers,
            'request_payload' => $payload,
            'response_status' => $response->status(),
            'response_body'   => $response->json() ?? $response->body(),
        ]);

        return $response;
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

        // registerDevice идёт с публичным токеном для первичных запросов
        // (выдан 1С, используется при каждой новой авторизации пользователя).
        $response = $this->post('registerDevice', $payload, env('ONEC_PUBLIC_AUTH_KEY'));

        return $response->json() ?? [];
    }

    /**
     * Формула хеша по инструкции 1С:
     * 1. timeStamp — unix-время в секундах (целое)
     * 2. timeKey — сумма цифр timeStamp (например 1738000000 -> 1+7+3+8+0+0+0+0+0+0 = 19)
     * 3. key = "1970-03-09" . timeKey (например "1970-03-0919")
     * 4. hash = HMAC-SHA256(message: "1970-03-09", key: key), в hex
     */
    protected function generateDeviceHash(int $timeStamp): string
    {
        $seed = '1970-03-09';
        $timeKey = array_sum(str_split((string) $timeStamp));
        $key = $seed . $timeKey;

        return hash_hmac('sha256', $seed, $key);
    }

    public function signIn(array $data, string $deviceAuthKey): array
    {
		$data['chainCode'] = env('ONEC_CHAIN_CODE', 261);
        $response = $this->post('signIn', $data, $deviceAuthKey);
        return $response->json();
    }

    public function confirmPhone(array $data, string $deviceAuthKey): array
    {
        $response = $this->post('confirmPhone', $data, $deviceAuthKey);
        return $response->json();
    }

    public function accountProfile(string $oneCToken): array
    {
        $headers = $this->headers('userProfile', $oneCToken);
        $response = Http::withHeaders($headers)
            ->withBody('', 'application/json')
            ->post($this->baseUrl);

        Log::info('1C userProfile call', [
            'request_headers' => $headers,
            'response_status' => $response->status(),
            'response_body'   => $response->json() ?? $response->body(),
        ]);

        return $response->json() ?? [];
    }

	public function sendRequest(string $requestName, array $payload, ?string $authKey = null): array
	{
		$response = $this->post($requestName, $payload, $authKey ?? env('DEFAULT_AUTH_KEY'));
		return $response->json();
	}

    public function changeProfile(array $data, string $oneCToken): array
    {
        $response = $this->post('changeProfile', $data, $oneCToken);
        return $response->json();
    }

    public function membershipList(string $oneCToken): array
    {
        $response = $this->post('membershipList', ['customerType' => 'self'], $oneCToken);
        return $response->json() ?? [];
    }

    public function freezeMembership(string $oneCToken, array $data): array
    {
        $response = $this->post('membershipFreezing', $data, $oneCToken);
        return $response->json() ?? [];
    }
}