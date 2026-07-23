<?php

namespace App\Http\Controllers;

use App\Enums\OrientationSessionStatus;
use App\Filament\Admin\Resources\OrientationSessions\OrientationSessionResource;
use App\Models\OrientationProgramme;
use App\Models\OrientationSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AdminOrientationSessionPrintController extends Controller
{
    public function individual(OrientationSession $orientationSession): View
    {
        Gate::authorize('viewAny', OrientationSession::class);
        Gate::authorize('view', $orientationSession);

        $orientationSession->load([
            'programme',
            'department',
            'sessionDuration',
            'deliveryMethod',
            'submittedBy',
            'presenters',
        ]);

        $programme = $orientationSession->programme;
        abort_unless($programme instanceof OrientationProgramme, 404);

        return view('admin.orientation-sessions.print', [
            'programme' => $programme,
            'sessions' => collect([$orientationSession]),
            'consolidated' => false,
            'includeDrafts' => $orientationSession->getAttribute('status') === OrientationSessionStatus::Draft,
            'backUrl' => OrientationSessionResource::getUrl('view', ['record' => $orientationSession]),
        ]);
    }

    public function consolidated(Request $request, OrientationProgramme $orientationProgramme): View
    {
        Gate::authorize('viewAny', OrientationSession::class);

        $validated = $request->validate([
            'include_drafts' => ['sometimes', 'boolean'],
        ]);
        $includeDrafts = filter_var($validated['include_drafts'] ?? false, FILTER_VALIDATE_BOOL);

        $sessions = OrientationSession::query()
            ->where('orientation_programme_id', $orientationProgramme->getKey())
            ->when(
                ! $includeDrafts,
                fn ($query) => $query->where('status', OrientationSessionStatus::Submitted->value),
            )
            ->with(['department', 'sessionDuration', 'deliveryMethod', 'submittedBy', 'presenters'])
            ->orderBy('department_id')
            ->orderBy('id')
            ->get();

        return view('admin.orientation-sessions.print', [
            'programme' => $orientationProgramme,
            'sessions' => $sessions,
            'consolidated' => true,
            'includeDrafts' => $includeDrafts,
            'backUrl' => OrientationSessionResource::getUrl('index'),
        ]);
    }
}
