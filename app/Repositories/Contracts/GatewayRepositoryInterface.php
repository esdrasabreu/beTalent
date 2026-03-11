<?php

namespace App\Repositories\Contracts;

use App\Models\Gateway;
use Illuminate\Database\Eloquent\Collection;

interface GatewayRepositoryInterface
{
    public function allOrderedByPriority(): Collection;
    public function getActiveOrderedByPriority(): Collection;
    public function update(Gateway $gateway, array $data): Gateway;
}
