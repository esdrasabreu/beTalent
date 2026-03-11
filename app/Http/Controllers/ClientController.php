<?php

namespace App\Http\Controllers;

use App\Http\Resources\ClientResource;
use App\Models\Client;
use App\Repositories\Contracts\ClientRepositoryInterface;
use Illuminate\Http\JsonResponse;

class ClientController extends Controller
{
    public function __construct(private ClientRepositoryInterface $clientRepository) {}

    public function index(): JsonResponse
    {
        return response()->json(ClientResource::collection($this->clientRepository->all()));
    }

    public function show(Client $client): JsonResponse
    {
        $client = $this->clientRepository->loadTransactions($client);
        return response()->json(ClientResource::make($client));
    }
}
