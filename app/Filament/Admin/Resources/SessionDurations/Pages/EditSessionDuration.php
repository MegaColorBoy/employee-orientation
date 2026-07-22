<?php

namespace App\Filament\Admin\Resources\SessionDurations\Pages;

use App\Filament\Admin\Resources\SessionDurations\SessionDurationResource;
use App\Models\SessionDuration;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditSessionDuration extends EditRecord
{
    protected static string $resource = SessionDurationResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $duration = $this->getRecord();

        assert($duration instanceof SessionDuration);

        if (($data['is_custom'] ?? false) && ($data['is_active'] ?? false)
            && SessionDuration::query()
                ->whereKeyNot($duration->getKey())
                ->where('is_custom', true)
                ->where('is_active', true)
                ->exists()) {
            throw ValidationException::withMessages([
                'data.is_custom' => __('admin.validation.one_active_custom_duration'),
            ]);
        }

        $data['duration_minutes'] = $data['is_custom'] ? null : ($data['duration_minutes'] ?? null);
        $data['updated_by'] = auth()->id();

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->before(fn (SessionDuration $record) => $record->update(['updated_by' => auth()->id()])),
            RestoreAction::make()
                ->after(fn (SessionDuration $record) => $record->update(['updated_by' => auth()->id()])),
        ];
    }
}
