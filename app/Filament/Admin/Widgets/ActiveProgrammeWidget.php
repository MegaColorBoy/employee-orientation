<?php

namespace App\Filament\Admin\Widgets;

use App\Enums\OrientationSessionStatus;
use App\Enums\ProgrammeStatus;
use App\Filament\Admin\Resources\OrientationProgrammes\OrientationProgrammeResource;
use App\Filament\Admin\Resources\OrientationSessions\OrientationSessionResource;
use App\Models\OrientationProgramme;
use App\Models\OrientationSession;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ActiveProgrammeWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && Gate::forUser($user)->allows('viewAny', OrientationSession::class);
    }

    protected function getHeading(): ?string
    {
        return __('admin.dashboard.heading');
    }

    protected function getStats(): array
    {
        $programme = OrientationProgramme::query()
            ->where('status', ProgrammeStatus::Open->value)
            ->latest('id')
            ->first();

        if (! $programme) {
            return [
                Stat::make(__('admin.dashboard.open_programme'), __('admin.dashboard.none'))
                    ->description(__('admin.dashboard.no_programme'))
                    ->color('gray')
                    ->icon('heroicon-o-calendar-days'),
            ];
        }

        $opensAt = $programme->getAttribute('submission_opens_at');
        $closesAt = $programme->getAttribute('submission_closes_at');
        $metrics = $this->metrics($programme);
        $completion = $metrics['total'] === 0
            ? 0
            : (int) round(($metrics['submitted'] / $metrics['total']) * 100);
        $programmeFilter = ['orientation_programme_id' => ['value' => $programme->getKey()]];

        return [
            Stat::make(__('admin.dashboard.programme'), $programme->localizedTitle())
                ->description($this->windowDescription($programme, $opensAt, $closesAt))
                ->color($programme->isAcceptingSubmissions() ? 'success' : 'warning')
                ->icon('heroicon-o-calendar-days')
                ->url(Gate::allows('update', $programme)
                    ? OrientationProgrammeResource::getUrl('edit', ['record' => $programme])
                    : null),
            Stat::make(__('admin.dashboard.submission_opens'), $this->formatDate($opensAt))
                ->icon('heroicon-o-play'),
            Stat::make(__('admin.dashboard.submission_closes'), $this->formatDate($closesAt))
                ->color('warning')
                ->icon('heroicon-o-stop'),
            Stat::make(__('admin.dashboard.active_departments'), $metrics['total'])
                ->description(__('admin.dashboard.active_departments_description'))
                ->icon('heroicon-o-building-office-2'),
            Stat::make(__('admin.dashboard.submitted'), $metrics['submitted'])
                ->description(__('admin.dashboard.submitted_description'))
                ->color('success')
                ->icon('heroicon-o-check-circle')
                ->url(OrientationSessionResource::getUrl('index', [
                    'tableFilters' => [
                        ...$programmeFilter,
                        'status' => ['value' => OrientationSessionStatus::Submitted->value],
                    ],
                ])),
            Stat::make(__('admin.dashboard.drafts'), $metrics['draft'])
                ->description(__('admin.dashboard.drafts_description'))
                ->color('warning')
                ->icon('heroicon-o-pencil-square')
                ->url(OrientationSessionResource::getUrl('index', [
                    'tableFilters' => [
                        ...$programmeFilter,
                        'status' => ['value' => OrientationSessionStatus::Draft->value],
                    ],
                ])),
            Stat::make(__('admin.dashboard.not_started'), $metrics['not_started'])
                ->description(__('admin.dashboard.not_started_description'))
                ->color($metrics['not_started'] > 0 ? 'gray' : 'success')
                ->icon('heroicon-o-minus-circle'),
            Stat::make(__('admin.dashboard.completion'), $completion.'%')
                ->description($metrics['total'] === 0
                    ? __('admin.dashboard.no_active_departments')
                    : __('admin.dashboard.completion_description'))
                ->color($completion === 100 && $metrics['total'] > 0 ? 'success' : 'info')
                ->icon('heroicon-o-chart-pie'),
        ];
    }

    /** @return array{total: int, submitted: int, draft: int, not_started: int} */
    private function metrics(OrientationProgramme $programme): array
    {
        $counts = DB::table('departments')
            ->leftJoin('orientation_sessions as sessions', function ($join) use ($programme): void {
                $join->on('sessions.department_id', '=', 'departments.id')
                    ->where('sessions.orientation_programme_id', $programme->getKey())
                    ->whereNull('sessions.deleted_at');
            })
            ->where('departments.is_active', true)
            ->whereNull('departments.deleted_at')
            ->selectRaw('COUNT(departments.id) as total_departments')
            ->selectRaw('SUM(CASE WHEN sessions.status = ? THEN 1 ELSE 0 END) as submitted_departments', [OrientationSessionStatus::Submitted->value])
            ->selectRaw('SUM(CASE WHEN sessions.status = ? THEN 1 ELSE 0 END) as draft_departments', [OrientationSessionStatus::Draft->value])
            ->selectRaw('SUM(CASE WHEN sessions.id IS NOT NULL THEN 1 ELSE 0 END) as started_departments')
            ->first();

        $total = (int) $counts->total_departments;
        $started = (int) ($counts->started_departments ?? 0);

        return [
            'total' => $total,
            'submitted' => (int) ($counts->submitted_departments ?? 0),
            'draft' => (int) ($counts->draft_departments ?? 0),
            'not_started' => max(0, $total - $started),
        ];
    }

    private function windowDescription(
        OrientationProgramme $programme,
        mixed $opensAt,
        mixed $closesAt,
    ): string {
        if ($programme->isAcceptingSubmissions()) {
            return __('admin.dashboard.window_active');
        }

        if ($opensAt instanceof Carbon && now()->isBefore($opensAt)) {
            return __('admin.dashboard.window_scheduled');
        }

        if ($closesAt instanceof Carbon && now()->isAfter($closesAt)) {
            return __('admin.dashboard.window_elapsed');
        }

        return __('admin.dashboard.window_unavailable');
    }

    private function formatDate(mixed $date): string
    {
        return $date instanceof Carbon
            ? $date->locale(app()->getLocale())->translatedFormat('M j, Y H:i')
            : __('admin.dashboard.not_set');
    }
}
