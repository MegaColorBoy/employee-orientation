<?php

namespace App\Filament\Admin\Resources\OperationalRecipients\Pages;

use App\Filament\Admin\Resources\OperationalRecipients\OperationalRecipientResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListOperationalRecipients extends ListRecords
{
    protected static string $resource = OperationalRecipientResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
