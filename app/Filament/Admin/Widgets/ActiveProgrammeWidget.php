<?php

namespace App\Filament\Admin\Widgets;

use App\Enums\PermissionName;
use App\Enums\ProgrammeStatus;
use App\Filament\Admin\Resources\OrientationProgrammes\OrientationProgrammeResource;
use App\Models\OrientationProgramme;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

class ActiveProgrammeWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $heading = 'Active orientation programme';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->can(PermissionName::ManageProgrammes->value);
    }

    protected function getStats(): array
    {
        $programme = OrientationProgramme::query()
            ->where('status', ProgrammeStatus::Open->value)
            ->first();

        if (! $programme) {
            return [
                Stat::make('Open programme', 'None')
                    ->description('Create a draft programme, configure its dates, then open it.')
                    ->color('gray')
                    ->icon('heroicon-o-calendar-days'),
            ];
        }

        $opensAt = $programme->getAttribute('submission_opens_at');
        $closesAt = $programme->getAttribute('submission_closes_at');

        return [
            Stat::make('Programme', $programme->localizedTitle())
                ->description($this->windowDescription($programme, $opensAt, $closesAt))
                ->color($programme->isAcceptingSubmissions() ? 'success' : 'warning')
                ->icon('heroicon-o-calendar-days')
                ->url(OrientationProgrammeResource::getUrl('edit', ['record' => $programme])),
            Stat::make('Submission opens', $this->formatDate($opensAt))
                ->icon('heroicon-o-play'),
            Stat::make('Submission closes', $this->formatDate($closesAt))
                ->color('warning')
                ->icon('heroicon-o-stop'),
        ];
    }

    private function windowDescription(
        OrientationProgramme $programme,
        mixed $opensAt,
        mixed $closesAt,
    ): string {
        if ($programme->isAcceptingSubmissions()) {
            return 'The submission window is currently open.';
        }

        if ($opensAt instanceof Carbon && now()->isBefore($opensAt)) {
            return 'The programme is open, but its submission window has not started.';
        }

        if ($closesAt instanceof Carbon && now()->isAfter($closesAt)) {
            return 'The programme is open, but its submission window has elapsed.';
        }

        return 'The submission window is unavailable.';
    }

    private function formatDate(mixed $date): string
    {
        return $date instanceof Carbon ? $date->format('M j, Y H:i') : 'Not set';
    }
}
