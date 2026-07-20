<?php

namespace Database\Factories;

use App\Enums\OrientationSessionStatus;
use App\Models\DeliveryMethod;
use App\Models\Department;
use App\Models\OrientationProgramme;
use App\Models\OrientationSession;
use App\Models\SessionDuration;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<OrientationSession> */
class OrientationSessionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'orientation_programme_id' => OrientationProgramme::factory(),
            'department_id' => Department::factory(),
            'submitted_by_user_id' => null,
            'representative_user_id' => null,
            'representative_name' => fake()->name(),
            'topics' => implode("\n", fake()->sentences(3)),
            'session_duration_id' => SessionDuration::factory(),
            'custom_duration' => null,
            'delivery_method_id' => DeliveryMethod::factory(),
            'status' => OrientationSessionStatus::Draft,
            'submitted_at' => null,
        ];
    }

    public function submitted(): static
    {
        return $this->state(fn () => [
            'submitted_by_user_id' => User::factory(),
            'status' => OrientationSessionStatus::Submitted,
            'submitted_at' => now(),
        ]);
    }
}
