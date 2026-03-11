<?php

namespace App\Http\Controllers;

use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use App\Repositories\Contracts\TransactionRepositoryInterface;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;

class TransactionController extends Controller
{
    public function __construct(
        private PaymentService $paymentService,
        private TransactionRepositoryInterface $transactionRepository
    ) {}

    public function index(): JsonResponse
    {
        $transactions = $this->transactionRepository->allWithRelations();
        return response()->json(TransactionResource::collection($transactions));
    }

    public function show(Transaction $transaction): JsonResponse
    {
        $transaction = $this->transactionRepository->loadRelations($transaction);
        return response()->json(TransactionResource::make($transaction));
    }

    public function refund(Transaction $transaction): JsonResponse
    {
        try {
            $refunded = $this->paymentService->refund($transaction);

            return response()->json([
                'message'     => 'Refund processed successfully.',
                'transaction' => TransactionResource::make($refunded),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Refund failed.',
                'error'   => $e->getMessage(),
            ], 422);
        }
    }
}
