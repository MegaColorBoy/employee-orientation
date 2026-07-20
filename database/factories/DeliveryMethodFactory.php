<?php

namespace Database\Factories;

use App\Models\DeliveryMethod;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DeliveryMethod> */
class DeliveryMethodFactory extends Factory
{
    public function definition(): array
    {
        $identifier = fake()->unique()->numberBetween(1, 100000);

        return [
            'title_en' => "Delivery method {$identifier}",
            'title_ar' => "طريقة التقديم {$identifier}",
            'is_active' => true,
            'sort_order' => fake()->numberBetween(0, 20),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
