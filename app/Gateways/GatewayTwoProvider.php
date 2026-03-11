<?php

namespace App\Gateways;

use Illuminate\Support\Facades\Http;
use Exception;

class GatewayTwoProvider implements GatewayInterface
{
    private string $baseUrl;
    private string $authToken;
    private string $authSecret;

    public function __construct()
    {
        $this->baseUrl = config('services.gateway2.url');
        $this->authToken = config('services.gateway2.token');
        $this->authSecret = config('services.gateway2.secret');
    }

    private function getClient()
    {
        return Http::withHeaders([
            'Gateway-Auth-Token' => $this->authToken,
            'Gateway-Auth-Secret' => $this->authSecret,
        ]);
    }

    public function charge(int $amount, string $name, string $email, string $cardNumber, string $cvv): array
    {
        $response = $this->getClient()->post("{$this->baseUrl}/transacoes", [
            'valor' => $amount,
            'nome' => $name,
            'email' => $email,
            'numeroCartao' => $cardNumber,
            'cvv' => $cvv,
        ]);

        if ($response->failed()) {
            throw new Exception("Gateway 2 Charge failed: " . $response->body());
        }

        $data = $response->json();
        return [
            'id' => $data['id'] ?? uniqid(),
            'status' => 'paid',
            'gateway_raw_response' => $data,
        ];
    }

    public function refund(string $transactionId): bool
    {
        $response = $this->getClient()->post("{$this->baseUrl}/transacoes/reembolso", [
            'id' => $transactionId,
        ]);

        if ($response->failed()) {
            throw new Exception("Gateway 2 Refund failed: " . $response->body());
        }

        return true;
    }
}
