<?php

namespace App\Filament\Admin\Resources\OrientationProgrammes\Pages;

use App\Filament\Admin\Resources\OrientationProgrammes\OrientationProgrammeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListOrientationProgrammes extends ListRecords
{
    protected static string $resource = OrientationProgrammeResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
