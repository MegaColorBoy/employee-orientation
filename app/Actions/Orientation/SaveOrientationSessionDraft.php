<?php

namespace App\Actions\Orientation;

use App\Enums\OrientationSessionStatus;
use App\Enums\ProgrammeStatus;
use App\Models\Department;
use App\Models\OrientationProgramme;
use App\Models\OrientationSession;
use App\Models\User;
use App\Support\DatabaseException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class SaveOrientationSessionDraft
{
    public function __construct(
        private ValidateOrientationSessionReferences $references,
        private ValidateOrientationSessionPresenters $presenters,
    ) {}

    /**
     * @param  array{
     *     presenter_ids: list<int>,
     *     topics: string|null,
     *     session_duration_id: int|null,
     *     custom_duration: string|null,
     *     delivery_method_id: int|null
     * }  $data
     */
    public function handle(User $user, array $data): OrientationSession
    {
        try {
            return DB::transaction(function () use ($user, $data): OrientationSession {
                $programme = OrientationProgramme::query()
                    ->where('status', ProgrammeStatus::Open->value)
                    ->latest('id')
                    ->lockForUpdate()
                    ->first();

                if (! $programme || ! $programme->isAcceptingSubmissions()) {
                    throw ValidationException::withMessages([
                        'form' => __('orientation.validation.submissions_unavailable'),
                    ]);
                }

                $department = Department::query()
                    ->whereKey($user->department_id)
                    ->where('is_active', true)
                    ->first();

                if (! $department) {
                    throw ValidationException::withMessages([
                        'form' => __('orientation.validation.department_unavailable'),
                    ]);
                }

                $session = OrientationSession::withTrashed()
                    ->where('orientation_programme_id', $programme->getKey())
                    ->where('department_id', $department->getKey())
                    ->lockForUpdate()
                    ->first();

                if ($session?->trashed()) {
                    throw ValidationException::withMessages([
                        'form' => __('orientation.validation.draft_unavailable'),
                    ]);
                }

                Gate::forUser($user)->authorize($session ? 'update' : 'create', $session ?? OrientationSession::class);

                $duration = $this->references->handle(
                    $data['session_duration_id'],
                    $data['custom_duration'],
                    $data['delivery_method_id'],
                    $session,
                );
                $presenters = $this->presenters->handle($data['presenter_ids'], false, $session);

                $session ??= new OrientationSession([
                    'orientation_programme_id' => $programme->getKey(),
                    'department_id' => $department->getKey(),
                    'created_by' => $user->getKey(),
                ]);

                $session->fill([
                    'topics' => $data['topics'],
                    'session_duration_id' => $data['session_duration_id'],
                    'custom_duration' => $duration?->is_custom ? $data['custom_duration'] : null,
                    'delivery_method_id' => $data['delivery_method_id'],
                    'status' => OrientationSessionStatus::Draft,
                    'submitted_at' => null,
                    'submitted_by_user_id' => null,
                    'updated_by' => $user->getKey(),
                ]);

                $editableFields = [
                    'topics',
                    'session_duration_id',
                    'custom_duration',
                    'delivery_method_id',
                ];
                $changedFields = array_values(array_intersect(array_keys($session->getDirty()), $editableFields));

                $session->save();

                $presenterPayload = [];
                foreach ($presenters as $presenter) {
                    $presenterPayload[$presenter->getKey()] = [
                        'presenter_employee_id' => $presenter->getAttribute('employee_id'),
                        'presenter_name_en' => $presenter->getAttribute('name_en'),
                        'presenter_name_ar' => $presenter->getAttribute('name_ar'),
                    ];
                }
                $existingPresenterIds = $session->presenters()->pluck('presenters.id')->sort()->values()->all();
                $session->presenters()->sync($presenterPayload);

                if ($existingPresenterIds !== $presenters->pluck('id')->sort()->values()->all()) {
                    $changedFields[] = 'presenters';
                }

                activity('orientation_sessions')
                    ->causedBy($user)
                    ->performedOn($session)
                    ->event('orientation_session_draft_saved')
                    ->withProperties(['changed_fields' => $changedFields])
                    ->log('Orientation session draft saved');

                return $session->refresh()->load('presenters');
            }, 3);
        } catch (QueryException $exception) {
            if (DatabaseException::isUniqueViolation($exception, 'orientation_sessions')) {
                throw ValidationException::withMessages([
                    'form' => __('orientation.validation.concurrent_change'),
                ]);
            }

            throw $exception;
        }
    }
}
