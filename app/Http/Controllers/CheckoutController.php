<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Http\Resources\TransactionResource;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;

class CheckoutController extends Controller
{
    private PaymentService $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    public function process(CheckoutRequest $request): JsonResponse
    {
        $validated = $request->validated();

        try {
            $transaction = $this->paymentService->purchase(
                $validated['products'],
                $validated['client'],
                [
                    'cardNumber' => $validated['card']['number'],
                    'cvv'        => $validated['card']['cvv'],
                ]
            );

            return response()->json([
                'message'     => 'Purchase completed successfully.',
                'transaction' => TransactionResource::make($transaction),
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Payment processing failed.',
                'error'   => $e->getMessage(),
            ], 422);
        }
    }
}
