<?php

namespace App\Filament\Admin\Resources\OperationalRecipients\Pages;

use App\Actions\OperationalRecipients\SaveOperationalRecipient;
use App\Filament\Admin\Resources\OperationalRecipients\OperationalRecipientResource;
use App\Models\OperationalRecipient;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditOperationalRecipient extends EditRecord
{
    protected static string $resource = OperationalRecipientResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $actor = auth()->user();
        assert($actor instanceof User && $record instanceof OperationalRecipient);

        return app(SaveOperationalRecipient::class)->handle($data, $actor, $record);
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->before(fn (OperationalRecipient $record) => $record->update(['is_active' => false, 'updated_by' => auth()->id()])),
            RestoreAction::make()->after(fn (OperationalRecipient $record) => $record->update(['updated_by' => auth()->id()])),
        ];
    }
}
