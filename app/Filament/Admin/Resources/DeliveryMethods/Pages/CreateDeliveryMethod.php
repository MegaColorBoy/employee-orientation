<?php

namespace App\Filament\Admin\Resources\DeliveryMethods\Pages;

use App\Filament\Admin\Resources\DeliveryMethods\DeliveryMethodResource;
use App\Models\DeliveryMethod;
use Filament\Resources\Pages\CreateRecord;

class CreateDeliveryMethod extends CreateRecord
{
    protected static string $resource = DeliveryMethodResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['sort_order'] = ((int) DeliveryMethod::query()->max('sort_order')) + 1;
        $data['created_by'] = auth()->id();
        $data['updated_by'] = auth()->id();

        return $data;
    }
}
