<?php

namespace App\Repositories\Contracts;

use App\Models\Client;
use Illuminate\Database\Eloquent\Collection;

interface ClientRepositoryInterface
{
    public function all(): Collection;
    public function loadTransactions(Client $client): Client;
    public function firstOrCreate(array $attributes): Client;
}
