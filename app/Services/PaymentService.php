<?php

namespace App\Services;

use App\Actions\ProcessPaymentAction;
use App\Actions\RefundTransactionAction;
use App\Models\Transaction;

class PaymentService
{
    public function __construct(
        private ProcessPaymentAction $processPaymentAction,
        private RefundTransactionAction $refundTransactionAction
    ) {}

    /**
     * Process a purchase by orchestrating the ProcessPaymentAction.
     */
    public function purchase(array $productList, array $clientData, array $cardData): Transaction
    {
        return $this->processPaymentAction->execute($productList, $clientData, $cardData);
    }

    /**
     * Refund a transaction by orchestrating the RefundTransactionAction.
     */
    public function refund(Transaction $transaction): Transaction
    {
        return $this->refundTransactionAction->execute($transaction);
    }
}
