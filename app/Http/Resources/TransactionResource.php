<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'external_id'       => $this->external_id,
            'status'            => $this->status,
            'amount'            => $this->amount,
            'card_last_numbers' => $this->card_last_numbers,
            'gateway'           => $this->whenLoaded('gateway', fn() => $this->gateway?->name),
            'client'            => $this->whenLoaded('client', fn() => [
                'id'    => $this->client->id,
                'name'  => $this->client->name,
                'email' => $this->client->email,
            ]),
            'products'          => ProductResource::collection($this->whenLoaded('products')),
            'created_at'        => $this->created_at,
        ];
    }
}
