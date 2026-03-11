<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client.name'         => ['required', 'string', 'max:255'],
            'client.email'        => ['required', 'email'],
            'products'            => ['required', 'array', 'min:1'],
            'products.*.id'       => ['required', 'integer', 'exists:products,id'],
            'products.*.quantity' => ['required', 'integer', 'min:1'],
            'card.number'         => ['required', 'string', 'size:16'],
            'card.cvv'            => ['required', 'string', 'min:3', 'max:4'],
        ];
    }
}
