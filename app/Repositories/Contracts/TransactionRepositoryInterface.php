<?php

namespace App\Repositories\Contracts;

use App\Models\Transaction;
use Illuminate\Database\Eloquent\Collection;

interface TransactionRepositoryInterface
{
    public function allWithRelations(): Collection;
    public function loadRelations(Transaction $transaction): Transaction;
    public function create(array $attributes): Transaction;
    public function attachProducts(Transaction $transaction, array $productsData): void;
    public function update(Transaction $transaction, array $attributes): Transaction;
}
