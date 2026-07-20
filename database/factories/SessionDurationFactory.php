<?php

namespace Database\Factories;

use App\Models\SessionDuration;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SessionDuration> */
class SessionDurationFactory extends Factory
{
    public function definition(): array
    {
        $minutes = fake()->randomElement([60, 90, 120, 150, 180, 240]);

        return [
            'title_en' => "{$minutes} minutes",
            'title_ar' => "{$minutes} دقيقة",
            'duration_minutes' => $minutes,
            'is_custom' => false,
            'is_active' => true,
            'sort_order' => fake()->numberBetween(0, 20),
        ];
    }

    public function custom(): static
    {
        return $this->state(fn () => [
            'title_en' => 'Other',
            'title_ar' => 'أخرى',
            'duration_minutes' => null,
            'is_custom' => true,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
