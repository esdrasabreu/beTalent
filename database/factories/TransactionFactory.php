<?php

namespace Database\Factories;

use App\Enums\TransactionStatus;
use App\Models\Client;
use App\Models\Gateway;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Transaction>
 */
class TransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id'         => Client::factory(),
            'gateway_id'        => Gateway::factory(),
            'external_id'       => $this->faker->uuid(),
            'status'            => TransactionStatus::PAID->value,
            'amount'            => $this->faker->numberBetween(500, 50000),
            'card_last_numbers' => $this->faker->numerify('####'),
        ];
    }
}
