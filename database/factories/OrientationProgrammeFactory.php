<?php

namespace Database\Factories;

use App\Enums\ProgrammeStatus;
use App\Models\OrientationProgramme;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<OrientationProgramme> */
class OrientationProgrammeFactory extends Factory
{
    public function definition(): array
    {
        $opensAt = now()->addDay();

        return [
            'title_en' => fake()->sentence(3),
            'title_ar' => 'برنامج التهيئة للموظفين الجدد',
            'submission_opens_at' => $opensAt,
            'submission_closes_at' => $opensAt->copy()->addWeeks(2),
            'status' => ProgrammeStatus::Draft,
        ];
    }

    public function open(): static
    {
        return $this->state(fn () => [
            'submission_opens_at' => now()->subDay(),
            'submission_closes_at' => now()->addWeek(),
            'status' => ProgrammeStatus::Open,
        ]);
    }

    public function closed(): static
    {
        return $this->state(fn () => [
            'submission_opens_at' => now()->subWeeks(2),
            'submission_closes_at' => now()->subWeek(),
            'status' => ProgrammeStatus::Closed,
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn () => ['status' => ProgrammeStatus::Archived]);
    }
}
