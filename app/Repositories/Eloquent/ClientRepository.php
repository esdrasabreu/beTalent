<?php

namespace App\Repositories\Eloquent;

use App\Models\Client;
use App\Repositories\Contracts\ClientRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class ClientRepository implements ClientRepositoryInterface
{
    public function all(): Collection
    {
        return Client::all();
    }

    public function loadTransactions(Client $client): Client
    {
        $client->load([
            'transactions' => fn($q) => $q->with(['gateway', 'products'])->latest(),
        ]);
        return $client;
    }

    public function firstOrCreate(array $attributes): Client
    {
        return Client::firstOrCreate(
            ['email' => $attributes['email']],
            ['name' => $attributes['name']]
        );
    }
}
