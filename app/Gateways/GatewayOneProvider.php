<?php

namespace App\Gateways;

use Illuminate\Support\Facades\Http;
use Exception;

class GatewayOneProvider implements GatewayInterface
{
    private string $baseUrl;
    private string $email;
    private string $token;

    public function __construct()
    {
        $this->baseUrl = config('services.gateway1.url');
        $this->email = config('services.gateway1.email');
        $this->token = config('services.gateway1.token');
    }

    private function getAuthToken(): string
    {
        $response = Http::post("{$this->baseUrl}/login", [
            'email' => $this->email,
            'token' => $this->token,
        ]);

        if ($response->failed()) {
            throw new Exception("Gateway 1 Login failed: " . $response->body());
        }

        return $response->json('token'); // assuming it returns { token: '...' }
    }

    public function charge(int $amount, string $name, string $email, string $cardNumber, string $cvv): array
    {
        $token = $this->getAuthToken();

        $response = Http::withToken($token)->post("{$this->baseUrl}/transactions", [
            'amount' => $amount,
            'name' => $name,
            'email' => $email,
            'cardNumber' => $cardNumber,
            'cvv' => $cvv,
        ]);

        if ($response->failed()) {
            throw new Exception("Gateway 1 Charge failed: " . $response->body());
        }

        $data = $response->json();
        return [
            'id' => $data['id'] ?? uniqid(), // Depending on actual mock response
            'status' => 'paid',
            'gateway_raw_response' => $data,
        ];
    }

    public function refund(string $transactionId): bool
    {
        $token = $this->getAuthToken();

        $response = Http::withToken($token)->post("{$this->baseUrl}/transactions/{$transactionId}/charge_back");

        if ($response->failed()) {
            throw new Exception("Gateway 1 Refund failed: " . $response->body());
        }

        return true;
    }
}
