<?php

namespace App\Http\Controllers;

use App\Actions\Orientation\SaveOrientationSessionDraft;
use App\Actions\Orientation\SubmitOrientationSession;
use App\Enums\OrientationSessionStatus;
use App\Enums\ProgrammeStatus;
use App\Http\Requests\SaveOrientationSessionDraftRequest;
use App\Http\Requests\SubmitOrientationSessionRequest;
use App\Models\DeliveryMethod;
use App\Models\Department;
use App\Models\OrientationProgramme;
use App\Models\OrientationSession;
use App\Models\Presenter;
use App\Models\SessionDuration;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrientationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        assert($user instanceof User);

        $programme = OrientationProgramme::query()
            ->where('status', ProgrammeStatus::Open->value)
            ->latest('id')
            ->first();
        $department = $user->department;
        $session = null;

        if ($programme && $department instanceof Department) {
            $session = OrientationSession::query()
                ->where('orientation_programme_id', $programme->getKey())
                ->where('department_id', $department->getKey())
                ->with('presenters')
                ->first();
        }

        if (! $programme && $department instanceof Department) {
            $session = OrientationSession::query()
                ->where('department_id', $department->getKey())
                ->where('status', OrientationSessionStatus::Submitted->value)
                ->whereHas('programme', fn ($query) => $query->where('status', ProgrammeStatus::Closed->value))
                ->with(['programme', 'sessionDuration', 'deliveryMethod', 'submittedBy', 'presenters'])
                ->latest('submitted_at')
                ->first();
            $historicalProgramme = $session?->programme;
            $programme = $historicalProgramme instanceof OrientationProgramme ? $historicalProgramme : null;
        }

        return view('orientation.index', [
            'programme' => $programme,
            'department' => $department,
            'session' => $session,
            'state' => $this->resolveState($programme, $department, $session),
            'durations' => $this->durations($session),
            'deliveryMethods' => $this->deliveryMethods($session),
            'presenters' => $this->presenters($session),
        ]);
    }

    public function saveDraft(
        SaveOrientationSessionDraftRequest $request,
        SaveOrientationSessionDraft $saveDraft,
    ): RedirectResponse {
        $user = $request->user();
        assert($user instanceof User);

        /** @var array{presenter_ids: list<int>, topics: string|null, session_duration_id: int|null, custom_duration: string|null, delivery_method_id: int|null} $data */
        $data = $request->validated();
        $saveDraft->handle($user, $data);

        return redirect()->route('orientation')->with('status', __('orientation.form.draft_saved'));
    }

    public function submit(
        SubmitOrientationSessionRequest $request,
        SubmitOrientationSession $submit,
    ): RedirectResponse {
        $user = $request->user();
        assert($user instanceof User);

        /** @var array{presenter_ids: list<int>, topics: string, session_duration_id: int, custom_duration: string|null, delivery_method_id: int} $data */
        $data = $request->validated();
        $submit->handle($user, $data);

        return redirect()->route('orientation')->with('status', __('orientation.form.submitted'));
    }

    public function printView(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        assert($user instanceof User);

        if ($user->department_id === null) {
            return redirect()->route('orientation')->withErrors([
                'form' => __('orientation.print.unavailable'),
            ]);
        }

        $openProgramme = OrientationProgramme::query()
            ->where('status', ProgrammeStatus::Open->value)
            ->latest('id')
            ->first();

        $sessionQuery = OrientationSession::query()
            ->where('department_id', $user->department_id)
            ->where('status', OrientationSessionStatus::Submitted->value)
            ->with(['programme', 'department', 'sessionDuration', 'deliveryMethod', 'submittedBy', 'presenters']);

        if ($openProgramme) {
            $session = $sessionQuery
                ->where('orientation_programme_id', $openProgramme->getKey())
                ->first();
        } else {
            $session = $sessionQuery
                ->whereHas('programme', fn ($query) => $query->where('status', ProgrammeStatus::Closed->value))
                ->latest('submitted_at')
                ->first();
        }

        if (! $session) {
            return redirect()->route('orientation')->withErrors([
                'form' => __('orientation.print.unavailable'),
            ]);
        }

        Gate::forUser($user)->authorize('view', $session);

        return view('orientation.print', ['session' => $session]);
    }

    private function resolveState(
        ?OrientationProgramme $programme,
        mixed $department,
        ?OrientationSession $session,
    ): string {
        if (! $department instanceof Department) {
            return 'missing_department';
        }

        if (! $department->is_active) {
            return 'inactive_department';
        }

        if (! $programme) {
            return 'no_programme';
        }

        if ($session?->getAttribute('status') === OrientationSessionStatus::Submitted) {
            return 'submitted';
        }

        if ($programme->isAcceptingSubmissions()) {
            return $session ? 'draft' : 'ready';
        }

        $opensAt = $programme->getAttribute('submission_opens_at');

        if ($opensAt && now()->isBefore($opensAt)) {
            return 'scheduled';
        }

        return 'window_closed';
    }

    /** @return Collection<int, SessionDuration> */
    private function durations(?OrientationSession $session): Collection
    {
        return SessionDuration::query()
            ->where(function ($query) use ($session): void {
                $query->where('is_active', true);

                if ($session?->session_duration_id) {
                    $query->orWhere('id', $session->session_duration_id);
                }
            })
            ->orderBy('sort_order')
            ->get();
    }

    /** @return Collection<int, DeliveryMethod> */
    private function deliveryMethods(?OrientationSession $session): Collection
    {
        return DeliveryMethod::query()
            ->where(function ($query) use ($session): void {
                $query->where('is_active', true);

                if ($session?->delivery_method_id) {
                    $query->orWhere('id', $session->delivery_method_id);
                }
            })
            ->orderBy('sort_order')
            ->get();
    }

    /** @return Collection<int, Presenter> */
    private function presenters(?OrientationSession $session): Collection
    {
        $selectedIds = $session?->presenters->modelKeys() ?? [];

        return Presenter::withTrashed()
            ->where(function ($query) use ($selectedIds): void {
                $query->where('is_active', true);

                if ($selectedIds !== []) {
                    $query->orWhereIn('id', $selectedIds);
                }
            })
            ->orderBy(app()->getLocale() === 'ar' ? 'name_ar' : 'name_en')
            ->orderBy('employee_id')
            ->get();
    }
}
