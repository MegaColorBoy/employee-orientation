<?php

namespace App\Models;

use App\Enums\OrientationSessionStatus;
use Database\Factories\OrientationSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'orientation_programme_id',
    'department_id',
    'submitted_by_user_id',
    'representative_user_id',
    'representative_name',
    'topics',
    'session_duration_id',
    'custom_duration',
    'delivery_method_id',
    'status',
    'submitted_at',
    'created_by',
    'updated_by',
])]
class OrientationSession extends Model
{
    /** @use HasFactory<OrientationSessionFactory> */
    use HasFactory, SoftDeletes;

    public function programme(): BelongsTo
    {
        return $this->belongsTo(OrientationProgramme::class, 'orientation_programme_id')->withTrashed();
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class)->withTrashed();
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by_user_id')->withTrashed();
    }

    public function representative(): BelongsTo
    {
        return $this->belongsTo(User::class, 'representative_user_id')->withTrashed();
    }

    public function presenters(): BelongsToMany
    {
        return $this->belongsToMany(Presenter::class)
            ->withTrashed()
            ->withPivot(['presenter_employee_id', 'presenter_name_en', 'presenter_name_ar'])
            ->withTimestamps();
    }

    public function presenterNames(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $column = $locale === 'ar' ? 'presenter_name_ar' : 'presenter_name_en';
        $names = $this->presenters
            ->map(function (Model $presenter) use ($column): array {
                $pivot = $presenter->getRelation('pivot');

                return [
                    'employee_id' => (string) $pivot->getAttribute('presenter_employee_id'),
                    'name' => (string) $pivot->getAttribute($column),
                ];
            })
            ->sortBy([['name', 'asc'], ['employee_id', 'asc']])
            ->pluck('name')
            ->filter()
            ->values();

        return $names->isNotEmpty() ? $names->implode(', ') : (string) $this->representative_name;
    }

    public function sessionDuration(): BelongsTo
    {
        return $this->belongsTo(SessionDuration::class)->withTrashed();
    }

    public function deliveryMethod(): BelongsTo
    {
        return $this->belongsTo(DeliveryMethod::class)->withTrashed();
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
            'status' => OrientationSessionStatus::class,
            'submitted_at' => 'datetime',
        ];
    }
}
