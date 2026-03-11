<?php

namespace App\Gateways;

interface GatewayInterface
{
    /**
     * @param int $amount in cents
     * @param string $name Name of the buyer
     * @param string $email Email of the buyer
     * @param string $cardNumber 16 digits card number
     * @param string $cvv Card CVV
     * @return array{id: string, status: string, gateway_raw_response: array}
     * @throws \Exception
     */
    public function charge(int $amount, string $name, string $email, string $cardNumber, string $cvv): array;

    /**
     * @param string $transactionId The external ID from the gateway
     * @return bool True if successful
     * @throws \Exception
     */
    public function refund(string $transactionId): bool;
}
