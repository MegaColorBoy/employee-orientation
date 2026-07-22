<?php

namespace App\Actions\Programmes;

use App\Enums\ProgrammeStatus;
use App\Models\OrientationProgramme;
use App\Models\OrientationSession;
use App\Models\User;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ProgrammeLifecycle
{
    public function open(OrientationProgramme $programme, User $actor): OrientationProgramme
    {
        Gate::forUser($actor)->authorize('open', $programme);

        return DB::transaction(function () use ($programme, $actor): OrientationProgramme {
            $lockedProgramme = $this->lockProgramme($programme);
            $this->assertStatus($lockedProgramme, ProgrammeStatus::Draft, __('admin.exceptions.programmes.open_draft_only'));

            $opensAt = $lockedProgramme->getAttribute('submission_opens_at');
            $closesAt = $lockedProgramme->getAttribute('submission_closes_at');

            if (! $opensAt instanceof Carbon || ! $closesAt instanceof Carbon) {
                throw new DomainException(__('admin.exceptions.programmes.dates_required'));
            }

            if ($opensAt->greaterThanOrEqualTo($closesAt)) {
                throw new DomainException(__('admin.exceptions.programmes.invalid_dates'));
            }

            $anotherOpenProgrammeExists = OrientationProgramme::query()
                ->whereKeyNot($lockedProgramme->getKey())
                ->where('status', ProgrammeStatus::Open->value)
                ->lockForUpdate()
                ->exists();

            if ($anotherOpenProgrammeExists) {
                throw new DomainException(__('admin.exceptions.programmes.already_open'));
            }

            return $this->transition($lockedProgramme, ProgrammeStatus::Open, $actor);
        }, 3);
    }

    public function close(OrientationProgramme $programme, User $actor): OrientationProgramme
    {
        Gate::forUser($actor)->authorize('close', $programme);

        return DB::transaction(function () use ($programme, $actor): OrientationProgramme {
            $lockedProgramme = $this->lockProgramme($programme);
            $this->assertStatus($lockedProgramme, ProgrammeStatus::Open, __('admin.exceptions.programmes.close_open_only'));

            return $this->transition($lockedProgramme, ProgrammeStatus::Closed, $actor);
        }, 3);
    }

    public function revertToDraft(OrientationProgramme $programme, User $actor): OrientationProgramme
    {
        Gate::forUser($actor)->authorize('revertToDraft', $programme);

        return DB::transaction(function () use ($programme, $actor): OrientationProgramme {
            $lockedProgramme = $this->lockProgramme($programme);
            $this->assertStatus($lockedProgramme, ProgrammeStatus::Open, __('admin.exceptions.programmes.revert_open_only'));

            $hasSessions = OrientationSession::withTrashed()
                ->where('orientation_programme_id', $lockedProgramme->getKey())
                ->lockForUpdate()
                ->exists();

            if ($hasSessions) {
                throw new DomainException(__('admin.exceptions.programmes.revert_has_sessions'));
            }

            return $this->transition($lockedProgramme, ProgrammeStatus::Draft, $actor);
        }, 3);
    }

    public function archive(OrientationProgramme $programme, User $actor): OrientationProgramme
    {
        Gate::forUser($actor)->authorize('archive', $programme);

        return DB::transaction(function () use ($programme, $actor): OrientationProgramme {
            $lockedProgramme = $this->lockProgramme($programme);
            $this->assertStatus($lockedProgramme, ProgrammeStatus::Closed, __('admin.exceptions.programmes.archive_closed_only'));

            return $this->transition($lockedProgramme, ProgrammeStatus::Archived, $actor);
        }, 3);
    }

    private function lockProgramme(OrientationProgramme $programme): OrientationProgramme
    {
        return OrientationProgramme::query()
            ->whereKey($programme->getKey())
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function assertStatus(OrientationProgramme $programme, ProgrammeStatus $expected, string $message): void
    {
        if ($programme->getAttribute('status') !== $expected) {
            throw new DomainException($message);
        }
    }

    private function transition(
        OrientationProgramme $programme,
        ProgrammeStatus $status,
        User $actor,
    ): OrientationProgramme {
        $previousStatus = $programme->getAttribute('status');

        $programme->update([
            'status' => $status,
            'updated_by' => $actor->getKey(),
        ]);

        $event = match ($status) {
            ProgrammeStatus::Open => 'programme_opened',
            ProgrammeStatus::Closed => 'programme_closed',
            ProgrammeStatus::Archived => 'programme_archived',
            ProgrammeStatus::Draft => 'programme_reverted_to_draft',
        };

        activity('programmes')
            ->causedBy($actor)
            ->performedOn($programme)
            ->event($event)
            ->withProperties([
                'from' => $previousStatus instanceof ProgrammeStatus ? $previousStatus->value : $previousStatus,
                'to' => $status->value,
            ])
            ->log(str_replace('_', ' ', ucfirst($event)));

        return $programme->refresh();
    }
}
