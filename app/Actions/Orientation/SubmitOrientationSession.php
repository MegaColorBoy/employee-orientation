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

class SubmitOrientationSession
{
    public function __construct(
        private ValidateOrientationSessionReferences $references,
        private QueueOrientationSessionSubmittedMail $queueSubmittedMail,
    ) {}

    /**
     * @param  array{
     *     representative_name: string,
     *     topics: string,
     *     session_duration_id: int,
     *     custom_duration: string|null,
     *     delivery_method_id: int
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

                if ($session?->getAttribute('status') === OrientationSessionStatus::Submitted) {
                    throw ValidationException::withMessages([
                        'form' => __('orientation.validation.already_submitted'),
                    ]);
                }

                if ($session) {
                    Gate::forUser($user)->authorize('submit', $session);
                } else {
                    Gate::forUser($user)->authorize('create', OrientationSession::class);
                    $session = new OrientationSession([
                        'orientation_programme_id' => $programme->getKey(),
                        'department_id' => $department->getKey(),
                        'created_by' => $user->getKey(),
                        'status' => OrientationSessionStatus::Draft,
                    ]);
                    Gate::forUser($user)->authorize('submit', $session);
                }

                $duration = $this->references->handle(
                    $data['session_duration_id'],
                    $data['custom_duration'],
                    $data['delivery_method_id'],
                    $session,
                    true,
                );

                $session->fill([
                    'representative_name' => $data['representative_name'],
                    'topics' => $data['topics'],
                    'session_duration_id' => $data['session_duration_id'],
                    'custom_duration' => $duration?->is_custom ? $data['custom_duration'] : null,
                    'delivery_method_id' => $data['delivery_method_id'],
                    'status' => OrientationSessionStatus::Submitted,
                    'submitted_at' => now(),
                    'submitted_by_user_id' => $user->getKey(),
                    'updated_by' => $user->getKey(),
                ])->save();

                activity('orientation_sessions')
                    ->causedBy($user)
                    ->performedOn($session)
                    ->event('orientation_session_submitted')
                    ->withProperties([
                        'programme_id' => $programme->getKey(),
                        'department_id' => $department->getKey(),
                    ])
                    ->log('Orientation session submitted');

                $this->queueSubmittedMail->handle($session, $user, $programme, $department);

                return $session->refresh();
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
