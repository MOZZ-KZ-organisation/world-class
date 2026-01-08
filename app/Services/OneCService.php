<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OneCService
{
    protected string $baseUrl = 'https://solutions.worldclass.ru/API/hs/external';

    protected function headers(string $request, ?string $authKey = null): array
    {
        $headers = [
			'Host' => 'solutions.worldclass.ru',
			'Content-Type' => 'application/json',
			'request' => $request,
			'language' => 'ru',
			'brand' => 'WorldClass',
			'auth-key' => $authKey ?? env('DEFAULT_AUTH_KEY'),
		];
        return $headers;
    }

    public function signIn(array $data): array
    {
		$data['chainCode'] = env('ONEC_CHAIN_CODE', 261);
        $response = Http::withHeaders($this->headers('signIn'))
            ->post($this->baseUrl, $data);
        return $response->json();
    }

    public function confirmPhone(array $data): array
    {
        $response = Http::withHeaders($this->headers('confirmPhone'))
            ->post($this->baseUrl, $data);
        return $response->json();
    }
	
	public function sendRequest(string $requestName, array $payload, ?string $authKey = null): array
	{
		$response = Http::withHeaders($this->headers($requestName, $authKey))
			->post($this->baseUrl, $payload);

		return $response->json();
	}
	
    public function getAccountProfile(string $authKey): array
    {
        return $this->sendRequest(
            'accountProfile', [], $authKey
        );
    }

	public function getUserSummary(string $authKey): array
	{
		$headers = array_merge(
			$this->headers('userSummary', $authKey)
		);
		$response = Http::withHeaders($headers)
			->post($this->baseUrl, []);
		return $response->json();
	}

    public function changeProfile(array $data, string $authKey): array
    {
        return $this->sendRequest(
            'changeProfile', $data, $authKey
        );
    }
}
