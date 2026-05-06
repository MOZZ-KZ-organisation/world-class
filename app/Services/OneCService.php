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
            'Accept' => 'application/json',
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

    public function accountProfile(string $oneCToken): array
    {
        $response = Http::withHeaders(
                $this->headers('userProfile', $oneCToken)
            )->withBody('', 'application/json')
            ->post($this->baseUrl);
        return $response->json() ?? [];
    }

	public function sendRequest(string $requestName, array $payload): array
	{
		$response = Http::withHeaders($this->headers($requestName))
			->post($this->baseUrl, $payload);
        Log::info('1C response', [
            'status' => $response->status(),
            'body' => $response->body(),
        ]);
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
}
