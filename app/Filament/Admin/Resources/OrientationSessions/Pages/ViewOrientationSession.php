<?php

namespace App\Filament\Admin\Resources\OrientationSessions\Pages;

use App\Filament\Admin\Resources\OrientationSessions\Actions\OrientationSessionActions;
use App\Filament\Admin\Resources\OrientationSessions\OrientationSessionResource;
use Filament\Resources\Pages\ViewRecord;

class ViewOrientationSession extends ViewRecord
{
    protected static string $resource = OrientationSessionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            OrientationSessionActions::reopen(),
            OrientationSessionActions::print(),
        ];
    }
}
