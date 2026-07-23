<?php

namespace App\Filament\Admin\Resources\Presenters\Pages;

use App\Filament\Admin\Resources\Presenters\PresenterResource;
use App\Models\Presenter;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditPresenter extends EditRecord
{
    protected static string $resource = PresenterResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['updated_by'] = auth()->id();

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->before(fn (Presenter $record) => $record->update(['is_active' => false, 'updated_by' => auth()->id()])),
            RestoreAction::make()->after(fn (Presenter $record) => $record->update(['updated_by' => auth()->id()])),
        ];
    }
}
