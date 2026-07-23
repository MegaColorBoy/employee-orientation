<?php

namespace App\Models;

use Database\Factories\OperationalRecipientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['email', 'is_active', 'created_by', 'updated_by'])]
class OperationalRecipient extends Model
{
    /** @use HasFactory<OperationalRecipientFactory> */
    use HasFactory, SoftDeletes;

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    protected function email(): Attribute
    {
        return Attribute::make(set: fn (mixed $value): string => mb_strtolower(trim((string) $value)));
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
