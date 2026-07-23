<?php

namespace App\Filament\Admin\Resources\Presenters\Pages;

use App\Filament\Admin\Resources\Presenters\PresenterResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePresenter extends CreateRecord
{
    protected static string $resource = PresenterResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();
        $data['updated_by'] = auth()->id();

        return $data;
    }
}
