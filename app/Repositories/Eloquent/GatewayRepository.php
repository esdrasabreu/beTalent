<?php

namespace App\Repositories\Eloquent;

use App\Models\Gateway;
use App\Repositories\Contracts\GatewayRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class GatewayRepository implements GatewayRepositoryInterface
{
    public function allOrderedByPriority(): Collection
    {
        return Gateway::orderBy('priority')->get();
    }

    public function getActiveOrderedByPriority(): Collection
    {
        return Gateway::where('is_active', true)->orderBy('priority')->get();
    }

    public function update(Gateway $gateway, array $data): Gateway
    {
        $gateway->update($data);
        return $gateway->fresh();
    }
}
