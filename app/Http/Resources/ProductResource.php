<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'name'       => $this->name,
            'amount'     => $this->amount,
            'quantity'   => $this->whenPivotLoaded('transaction_product', fn() => $this->pivot->quantity),
            'created_at' => $this->created_at,
        ];
    }
}
