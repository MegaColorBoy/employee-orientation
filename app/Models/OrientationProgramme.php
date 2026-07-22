<?php

namespace App\Models;

use App\Enums\ProgrammeStatus;
use App\Models\Concerns\HasLocalizedTitle;
use Database\Factories\OrientationProgrammeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

#[Fillable(['title_en', 'title_ar', 'submission_opens_at', 'submission_closes_at', 'status', 'created_by', 'updated_by'])]
class OrientationProgramme extends Model
{
    /** @use HasFactory<OrientationProgrammeFactory> */
    use HasFactory, HasLocalizedTitle, SoftDeletes;

    protected static function booted(): void
    {
        static::saving(function (OrientationProgramme $programme): void {
            $programme->setAttribute(
                'open_slot',
                $programme->getAttribute('status') === ProgrammeStatus::Open ? true : null,
            );
        });
    }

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

    public function isAcceptingSubmissions(?Carbon $at = null): bool
    {
        $at ??= now();
        $status = $this->getAttribute('status');

        return $status === ProgrammeStatus::Open
            && $this->submission_opens_at !== null
            && $this->submission_closes_at !== null
            && $at->betweenIncluded($this->submission_opens_at, $this->submission_closes_at);
    }

    protected function casts(): array
    {
        return [
            'submission_opens_at' => 'datetime',
            'submission_closes_at' => 'datetime',
            'status' => ProgrammeStatus::class,
            'open_slot' => 'boolean',
        ];
    }
}
