<?php

namespace App\Filament\Admin\Resources\SessionDurations\Pages;

use App\Filament\Admin\Resources\SessionDurations\SessionDurationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSessionDurations extends ListRecords
{
    protected static string $resource = SessionDurationResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
