<?php

namespace App\Filament\Admin\Resources\DeliveryMethods\Pages;

use App\Filament\Admin\Resources\DeliveryMethods\DeliveryMethodResource;
use App\Models\DeliveryMethod;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditDeliveryMethod extends EditRecord
{
    protected static string $resource = DeliveryMethodResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['updated_by'] = auth()->id();

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->before(fn (DeliveryMethod $record) => $record->update(['updated_by' => auth()->id()])),
            RestoreAction::make()
                ->after(fn (DeliveryMethod $record) => $record->update(['updated_by' => auth()->id()])),
        ];
    }
}
