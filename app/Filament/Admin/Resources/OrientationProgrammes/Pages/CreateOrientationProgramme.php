<?php

namespace App\Filament\Admin\Resources\OrientationProgrammes\Pages;

use App\Enums\ProgrammeStatus;
use App\Filament\Admin\Resources\OrientationProgrammes\OrientationProgrammeResource;
use Filament\Resources\Pages\CreateRecord;

class CreateOrientationProgramme extends CreateRecord
{
    protected static string $resource = OrientationProgrammeResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['status'] = ProgrammeStatus::Draft;
        $data['created_by'] = auth()->id();
        $data['updated_by'] = auth()->id();

        return $data;
    }
}
