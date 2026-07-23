<?php

namespace App\Actions\OperationalRecipients;

use App\Models\OperationalRecipient;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveOperationalRecipient
{
    /** @param array{email: string, is_active: bool} $data */
    public function handle(array $data, User $actor, ?OperationalRecipient $recipient = null): OperationalRecipient
    {
        return Cache::lock('operational-recipients:write', 10)->block(5, function () use ($data, $actor, $recipient): OperationalRecipient {
            return DB::transaction(function () use ($data, $actor, $recipient): OperationalRecipient {
                if ($recipient) {
                    $recipient = OperationalRecipient::withTrashed()
                        ->lockForUpdate()
                        ->findOrFail($recipient->getKey());
                }

                $email = mb_strtolower(trim($data['email']));
                $duplicateExists = OperationalRecipient::withTrashed()
                    ->where('email', $email)
                    ->when($recipient, fn ($query) => $query->whereKeyNot($recipient->getKey()))
                    ->exists();

                if ($duplicateExists) {
                    throw ValidationException::withMessages([
                        'email' => __('validation.unique', ['attribute' => __('admin.forms.operational_recipients.fields.email')]),
                    ]);
                }

                if ($data['is_active'] && ! $recipient?->is_active
                    && OperationalRecipient::query()->where('is_active', true)->count() >= 50) {
                    throw ValidationException::withMessages([
                        'is_active' => __('admin.validation.operational_recipient_limit'),
                    ]);
                }

                $recipient ??= new OperationalRecipient(['created_by' => $actor->getKey()]);
                $recipient->fill([
                    'email' => $email,
                    'is_active' => $data['is_active'],
                    'updated_by' => $actor->getKey(),
                ])->save();

                return $recipient;
            });
        });
    }
}
