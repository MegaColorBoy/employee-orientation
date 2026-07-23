<?php

namespace App\Filament\Admin\Resources\Presenters\Pages;

use App\Filament\Admin\Resources\Presenters\PresenterResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPresenters extends ListRecords
{
    protected static string $resource = PresenterResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
