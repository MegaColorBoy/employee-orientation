<?php

namespace App\Observers;

use App\Models\DeliveryMethod;
use App\Models\Department;
use App\Models\OperationalRecipient;
use App\Models\OrientationProgramme;
use App\Models\Presenter;
use App\Models\SessionDuration;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AdministrativeModelObserver
{
    public function created(Model $model): void
    {
        $this->record($model, 'created');
    }

    public function updated(Model $model): void
    {
        $changedFields = array_values(array_diff(
            array_keys($model->getChanges()),
            ['created_at', 'updated_at', 'created_by', 'updated_by'],
        ));

        if ($changedFields !== []) {
            $this->record($model, 'updated', $changedFields);
        }
    }

    public function deleted(Model $model): void
    {
        $this->record($model, 'deleted');
    }

    public function restored(Model $model): void
    {
        $this->record($model, 'restored');
    }

    /** @param list<string> $changedFields */
    private function record(Model $model, string $operation, array $changedFields = []): void
    {
        $actor = auth()->user();

        if (! $actor instanceof User) {
            return;
        }

        $prefix = match ($model::class) {
            Department::class => 'department',
            SessionDuration::class => 'session_duration',
            DeliveryMethod::class => 'delivery_method',
            OrientationProgramme::class => 'orientation_programme',
            Presenter::class => 'presenter',
            OperationalRecipient::class => 'operational_recipient',
            default => null,
        };

        if ($prefix === null) {
            return;
        }

        $activity = activity($prefix)
            ->causedBy($actor)
            ->performedOn($model)
            ->event($prefix.'_'.$operation);

        if ($changedFields !== []) {
            $activity->withProperty('changed_fields', $changedFields);
        }

        $activity->log(str_replace('_', ' ', ucfirst($prefix.' '.$operation)));
    }
}
