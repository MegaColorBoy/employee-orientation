<?php

namespace App\Filament\Admin\Resources\OrientationProgrammes\Pages;

use App\Filament\Admin\Resources\OrientationProgrammes\Actions\ProgrammeLifecycleActions;
use App\Filament\Admin\Resources\OrientationProgrammes\OrientationProgrammeResource;
use App\Models\OrientationProgramme;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditOrientationProgramme extends EditRecord
{
    protected static string $resource = OrientationProgrammeResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['updated_by'] = auth()->id();

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            ProgrammeLifecycleActions::open(),
            ProgrammeLifecycleActions::revertToDraft(),
            ProgrammeLifecycleActions::close(),
            ProgrammeLifecycleActions::archive(),
            DeleteAction::make()
                ->before(fn (OrientationProgramme $record) => $record->update(['updated_by' => auth()->id()])),
            RestoreAction::make()
                ->after(fn (OrientationProgramme $record) => $record->update(['updated_by' => auth()->id()])),
        ];
    }
}
