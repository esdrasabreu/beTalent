<?php

namespace App\Actions;

use App\Enums\TransactionStatus;
use App\Models\Transaction;
use App\Repositories\Contracts\ClientRepositoryInterface;
use App\Repositories\Contracts\GatewayRepositoryInterface;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Repositories\Contracts\TransactionRepositoryInterface;
use App\Services\GatewayResolver;
use Exception;
use Illuminate\Support\Facades\DB;

class ProcessPaymentAction
{
    public function __construct(
        private ProductRepositoryInterface $productRepository,
        private ClientRepositoryInterface $clientRepository,
        private GatewayRepositoryInterface $gatewayRepository,
        private TransactionRepositoryInterface $transactionRepository,
        private GatewayResolver $gatewayResolver
    ) {}

    public function execute(array $productList, array $clientData, array $cardData): Transaction
    {
        // 1. Calculate total amount from products
        $products = $this->productRepository->findMany(array_column($productList, 'id'));
        $quantityMap = array_column($productList, 'quantity', 'id');
        $totalAmount = 0;
        foreach ($products as $product) {
            $totalAmount += $product->amount * ($quantityMap[$product->id] ?? 1);
        }

        // 2. Resolve or create client
        $client = $this->clientRepository->firstOrCreate([
            'email' => $clientData['email'],
            'name'  => $clientData['name']
        ]);

        // 3. Get active gateways sorted by priority
        $gateways = $this->gatewayRepository->getActiveOrderedByPriority();

        if ($gateways->isEmpty()) {
            throw new Exception('No active gateways available.');
        }

        // 4. Try each gateway in order
        $lastException = null;
        $cardLastNumbers = substr($cardData['cardNumber'], -4);

        foreach ($gateways as $gateway) {
            /** @var \App\Models\Gateway $gateway */
            try {
                $provider = $this->gatewayResolver->resolve($gateway);
                $result = $provider->charge(
                    $totalAmount,
                    $clientData['name'],
                    $clientData['email'],
                    $cardData['cardNumber'],
                    $cardData['cvv']
                );

                // 5. Persist the transaction on success
                return DB::transaction(function () use ($client, $gateway, $result, $totalAmount, $cardLastNumbers, $products, $quantityMap) {
                    $transaction = $this->transactionRepository->create([
                        'client_id'         => $client->id,
                        'gateway_id'        => $gateway->id,
                        'external_id'       => $result['id'],
                        'status'            => TransactionStatus::PAID,
                        'amount'            => $totalAmount,
                        'card_last_numbers' => $cardLastNumbers,
                    ]);

                    // Attach products with quantities
                    $pivotData = [];
                    foreach ($products as $product) {
                        $pivotData[$product->id] = ['quantity' => $quantityMap[$product->id] ?? 1];
                    }
                    $this->transactionRepository->attachProducts($transaction, $pivotData);

                    return $this->transactionRepository->loadRelations($transaction);
                });

            } catch (Exception $e) {
                $lastException = $e;
                continue; // Try next gateway
            }
        }

        throw new Exception('All gateways failed. Last error: ' . $lastException->getMessage());
    }
}
