<?php

namespace App\Filament\Admin\Resources\OperationalRecipients\Pages;

use App\Actions\OperationalRecipients\SaveOperationalRecipient;
use App\Filament\Admin\Resources\OperationalRecipients\OperationalRecipientResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateOperationalRecipient extends CreateRecord
{
    protected static string $resource = OperationalRecipientResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $actor = auth()->user();
        assert($actor instanceof User);

        return app(SaveOperationalRecipient::class)->handle($data, $actor);
    }
}
