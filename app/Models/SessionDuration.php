<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedTitle;
use Database\Factories\SessionDurationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['title_en', 'title_ar', 'duration_minutes', 'is_custom', 'is_active', 'sort_order', 'created_by', 'updated_by'])]
class SessionDuration extends Model
{
    /** @use HasFactory<SessionDurationFactory> */
    use HasFactory, HasLocalizedTitle, SoftDeletes;

    public function orientationSessions(): HasMany
    {
        return $this->hasMany(OrientationSession::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'is_custom' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
