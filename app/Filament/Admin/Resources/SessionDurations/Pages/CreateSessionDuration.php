<?php

namespace App\Filament\Admin\Resources\SessionDurations\Pages;

use App\Filament\Admin\Resources\SessionDurations\SessionDurationResource;
use App\Models\SessionDuration;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateSessionDuration extends CreateRecord
{
    protected static string $resource = SessionDurationResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->ensureCustomDurationIsUnique($data);

        $data['duration_minutes'] = $data['is_custom'] ? null : ($data['duration_minutes'] ?? null);
        $data['sort_order'] = ((int) SessionDuration::query()->max('sort_order')) + 1;
        $data['created_by'] = auth()->id();
        $data['updated_by'] = auth()->id();

        return $data;
    }

    private function ensureCustomDurationIsUnique(array $data): void
    {
        if (($data['is_custom'] ?? false) && ($data['is_active'] ?? false)
            && SessionDuration::query()->where('is_custom', true)->where('is_active', true)->exists()) {
            throw ValidationException::withMessages([
                'data.is_custom' => __('admin.validation.one_active_custom_duration'),
            ]);
        }
    }
}
