<?php

namespace App\Actions\Orientation;

use App\Enums\OrientationSessionStatus;
use App\Models\OrientationProgramme;
use App\Models\OrientationSession;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ReopenOrientationSession
{
    public function handle(OrientationSession $session, User $actor): OrientationSession
    {
        Gate::forUser($actor)->authorize('reopen', $session);

        return DB::transaction(function () use ($session, $actor): OrientationSession {
            $programme = OrientationProgramme::query()
                ->whereKey($session->orientation_programme_id)
                ->lockForUpdate()
                ->first();

            if (! $programme || ! $programme->isAcceptingSubmissions()) {
                throw new DomainException(__('admin.orientation_sessions.actions.reopen.programme_unavailable'));
            }

            $lockedSession = OrientationSession::query()
                ->whereKey($session->getKey())
                ->lockForUpdate()
                ->first();

            if (! $lockedSession || $lockedSession->getAttribute('status') !== OrientationSessionStatus::Submitted) {
                throw new DomainException(__('admin.orientation_sessions.actions.reopen.invalid_state'));
            }

            Gate::forUser($actor)->authorize('reopen', $lockedSession);

            $lockedSession->update([
                'status' => OrientationSessionStatus::Draft,
                'submitted_at' => null,
                'submitted_by_user_id' => null,
                'updated_by' => $actor->getKey(),
            ]);

            activity('orientation_sessions')
                ->causedBy($actor)
                ->performedOn($lockedSession)
                ->event('orientation_session_reopened')
                ->withProperties([
                    'programme_id' => $lockedSession->orientation_programme_id,
                    'department_id' => $lockedSession->department_id,
                    'from' => OrientationSessionStatus::Submitted->value,
                    'to' => OrientationSessionStatus::Draft->value,
                ])
                ->log('Orientation session reopened');

            return $lockedSession->refresh();
        }, 3);
    }
}
