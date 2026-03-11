<?php

namespace App\Repositories\Eloquent;

use App\Models\Transaction;
use App\Repositories\Contracts\TransactionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class TransactionRepository implements TransactionRepositoryInterface
{
    public function allWithRelations(): Collection
    {
        return Transaction::with(['client', 'gateway', 'products'])->latest()->get();
    }

    public function loadRelations(Transaction $transaction): Transaction
    {
        return $transaction->load(['client', 'gateway', 'products']);
    }

    public function create(array $attributes): Transaction
    {
        return Transaction::create($attributes);
    }

    public function attachProducts(Transaction $transaction, array $productsData): void
    {
        $transaction->products()->attach($productsData);
    }

    public function update(Transaction $transaction, array $attributes): Transaction
    {
        $transaction->update($attributes);
        return $transaction->fresh();
    }
}
