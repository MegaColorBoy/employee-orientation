<?php

namespace Database\Factories;

use App\Models\OperationalRecipient;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<OperationalRecipient> */
class OperationalRecipientFactory extends Factory
{
    protected $model = OperationalRecipient::class;

    public function definition(): array
    {
        return [
            'email' => $this->faker->unique()->safeEmail(),
            'is_active' => true,
        ];
    }
}
