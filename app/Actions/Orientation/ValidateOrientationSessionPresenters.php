<?php

namespace App\Actions\Orientation;

use App\Models\OrientationSession;
use App\Models\Presenter;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ValidateOrientationSessionPresenters
{
    /** @param list<int> $presenterIds
     * @return Collection<int, Presenter>
     */
    public function handle(
        array $presenterIds,
        bool $required,
        ?OrientationSession $session = null,
    ): Collection {
        $uniquePresenterIds = array_values(array_unique($presenterIds));

        if (count($uniquePresenterIds) !== count($presenterIds)) {
            throw ValidationException::withMessages([
                'presenter_ids' => __('orientation.validation.distinct'),
            ]);
        }

        $presenterIds = $uniquePresenterIds;

        if (($required && count($presenterIds) < 1) || count($presenterIds) > 10) {
            throw ValidationException::withMessages([
                'presenter_ids' => __('orientation.validation.presenters_count'),
            ]);
        }

        $existingPresenterIds = $required || ! $session
            ? []
            : $session->presenters()->pluck('presenters.id')->all();
        $presenters = Presenter::withTrashed()
            ->whereIn('id', $presenterIds)
            ->where(function ($query) use ($existingPresenterIds): void {
                $query->where(function ($query): void {
                    $query->where('is_active', true)->whereNull('deleted_at');
                });

                if ($existingPresenterIds !== []) {
                    $query->orWhereIn('id', $existingPresenterIds);
                }
            })
            ->lockForUpdate()
            ->get();

        if ($presenters->count() !== count($presenterIds)) {
            throw ValidationException::withMessages([
                'presenter_ids' => __('orientation.validation.invalid_presenter'),
            ]);
        }

        return $presenters;
    }
}
