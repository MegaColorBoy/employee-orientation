<?php

namespace App\Filament\Admin\Resources\OrientationSessions\Pages;

use App\Filament\Admin\Resources\OrientationSessions\OrientationSessionResource;
use App\Models\OrientationProgramme;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\ListRecords;

class ListOrientationSessions extends ListRecords
{
    protected static string $resource = OrientationSessionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('printProgramme')
                ->label(__('admin.orientation_sessions.actions.print_programme.label'))
                ->icon('heroicon-o-printer')
                ->schema([
                    Select::make('programme_id')
                        ->label(__('admin.orientation_sessions.actions.print_programme.programme'))
                        ->helperText(__('admin.orientation_sessions.actions.print_programme.programme_helper'))
                        ->options(fn (): array => OrientationProgramme::query()
                            ->orderBy('title_en')
                            ->get()
                            ->mapWithKeys(fn (OrientationProgramme $programme): array => [
                                $programme->getKey() => $programme->localizedTitle(),
                            ])
                            ->all())
                        ->searchable()
                        ->required(),
                    Toggle::make('include_drafts')
                        ->label(__('admin.orientation_sessions.actions.print_programme.include_drafts'))
                        ->helperText(__('admin.orientation_sessions.actions.print_programme.include_drafts_helper'))
                        ->default(false),
                ])
                ->modalHeading(__('admin.orientation_sessions.actions.print_programme.heading'))
                ->modalDescription(__('admin.orientation_sessions.actions.print_programme.description'))
                ->modalSubmitActionLabel(__('admin.orientation_sessions.actions.print_programme.confirm'))
                ->action(function (array $data) {
                    return redirect()->route('admin.orientation-sessions.print-programme', [
                        'orientationProgramme' => $data['programme_id'],
                        'include_drafts' => ($data['include_drafts'] ?? false) ? 1 : 0,
                    ]);
                }),
        ];
    }
}
