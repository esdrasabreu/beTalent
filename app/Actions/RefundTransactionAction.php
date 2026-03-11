<?php

namespace App\Actions;

use App\Enums\TransactionStatus;
use App\Models\Transaction;
use App\Repositories\Contracts\TransactionRepositoryInterface;
use App\Services\GatewayResolver;
use Exception;

class RefundTransactionAction
{
    public function __construct(
        private TransactionRepositoryInterface $transactionRepository,
        private GatewayResolver $gatewayResolver
    ) {}

    public function execute(Transaction $transaction): Transaction
    {
        if ($transaction->status === TransactionStatus::REFUNDED) {
            throw new Exception('Transaction is already refunded.');
        }

        if (!$transaction->gateway) {
            throw new Exception('Transaction has no associated gateway, cannot refund.');
        }

        $provider = $this->gatewayResolver->resolve($transaction->gateway);
        $provider->refund($transaction->external_id);

        $this->transactionRepository->update($transaction, [
            'status' => TransactionStatus::REFUNDED
        ]);

        return $this->transactionRepository->loadRelations($transaction);
    }
}
