<?php

namespace App\Http\Controllers;

use App\Http\Requests\GatewayPriorityRequest;
use App\Http\Requests\GatewayStatusRequest;
use App\Http\Resources\GatewayResource;
use App\Models\Gateway;
use App\Repositories\Contracts\GatewayRepositoryInterface;
use Illuminate\Http\JsonResponse;

class GatewayController extends Controller
{
    public function __construct(private GatewayRepositoryInterface $gatewayRepository) {}

    public function index(): JsonResponse
    {
        $gateways = $this->gatewayRepository->allOrderedByPriority();
        return response()->json(GatewayResource::collection($gateways));
    }

    public function updateStatus(GatewayStatusRequest $request, Gateway $gateway): JsonResponse
    {
        $updated = $this->gatewayRepository->update($gateway, ['is_active' => $request->is_active]);

        return response()->json([
            'message' => 'Gateway status updated.',
            'gateway' => GatewayResource::make($updated),
        ]);
    }

    public function updatePriority(GatewayPriorityRequest $request, Gateway $gateway): JsonResponse
    {
        $updated = $this->gatewayRepository->update($gateway, ['priority' => $request->priority]);

        return response()->json([
            'message' => 'Gateway priority updated.',
            'gateway' => GatewayResource::make($updated),
        ]);
    }
}
