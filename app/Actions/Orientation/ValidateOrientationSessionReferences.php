<?php

namespace App\Actions\Orientation;

use App\Models\DeliveryMethod;
use App\Models\OrientationSession;
use App\Models\SessionDuration;
use Illuminate\Validation\ValidationException;

class ValidateOrientationSessionReferences
{
    public function handle(
        ?int $durationId,
        ?string $customDuration,
        ?int $methodId,
        ?OrientationSession $session,
        bool $forSubmission = false,
    ): ?SessionDuration {
        $duration = $this->duration($durationId, $session);
        $this->assertDeliveryMethod($methodId, $session);

        if ($forSubmission && $duration?->is_custom && $customDuration === null) {
            throw ValidationException::withMessages([
                'custom_duration' => __('orientation.validation.custom_duration_required'),
            ]);
        }

        return $duration;
    }

    private function duration(?int $durationId, ?OrientationSession $session): ?SessionDuration
    {
        if ($durationId === null) {
            return null;
        }

        $duration = SessionDuration::query()
            ->whereKey($durationId)
            ->where(function ($query) use ($session, $durationId): void {
                $query->where('is_active', true);

                if ($session?->session_duration_id === $durationId) {
                    $query->orWhere('id', $durationId);
                }
            })
            ->first();

        if (! $duration) {
            throw ValidationException::withMessages([
                'session_duration_id' => __('orientation.validation.invalid_duration'),
            ]);
        }

        return $duration;
    }

    private function assertDeliveryMethod(?int $methodId, ?OrientationSession $session): void
    {
        if ($methodId === null) {
            return;
        }

        $valid = DeliveryMethod::query()
            ->whereKey($methodId)
            ->where(function ($query) use ($session, $methodId): void {
                $query->where('is_active', true);

                if ($session?->delivery_method_id === $methodId) {
                    $query->orWhere('id', $methodId);
                }
            })
            ->exists();

        if (! $valid) {
            throw ValidationException::withMessages([
                'delivery_method_id' => __('orientation.validation.invalid_delivery_method'),
            ]);
        }
    }
}
