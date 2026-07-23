<?php

namespace Database\Factories;

use App\Models\Presenter;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Presenter> */
class PresenterFactory extends Factory
{
    protected $model = Presenter::class;

    public function definition(): array
    {
        return [
            'employee_id' => 'EMP-'.$this->faker->unique()->numerify('#####'),
            'name_en' => $this->faker->name(),
            'name_ar' => 'مقدم '.$this->faker->unique()->numberBetween(1, 99999),
            'email' => $this->faker->optional()->safeEmail(),
            'is_active' => true,
        ];
    }
}
