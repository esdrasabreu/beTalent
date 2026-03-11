<?php

namespace App\Services;

use App\Gateways\GatewayInterface;
use App\Gateways\GatewayOneProvider;
use App\Gateways\GatewayTwoProvider;
use App\Models\Gateway;
use Exception;

class GatewayResolver
{
    /**
     * Map gateway DB priority to provider instances.
     */
    public function resolve(Gateway $gateway): GatewayInterface
    {
        return match ($gateway->name) {
            'Gateway 1' => new GatewayOneProvider(),
            'Gateway 2' => new GatewayTwoProvider(),
            default => throw new Exception("Unknown gateway: {$gateway->name}"),
        };
    }
}
