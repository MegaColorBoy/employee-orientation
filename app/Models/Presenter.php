<?php

namespace App\Models;

use Database\Factories\PresenterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['employee_id', 'name_en', 'name_ar', 'email', 'is_active', 'created_by', 'updated_by'])]
class Presenter extends Model
{
    /** @use HasFactory<PresenterFactory> */
    use HasFactory, SoftDeletes;

    public function localizedName(?string $locale = null): string
    {
        return (string) $this->getAttribute(($locale ?? app()->getLocale()) === 'ar' ? 'name_ar' : 'name_en');
    }

    public function orientationSessions(): BelongsToMany
    {
        return $this->belongsToMany(OrientationSession::class)
            ->withPivot(['presenter_employee_id', 'presenter_name_en', 'presenter_name_ar'])
            ->withTimestamps();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    protected function employeeId(): Attribute
    {
        return Attribute::make(set: fn (mixed $value): string => mb_strtoupper(trim((string) $value)));
    }

    protected function email(): Attribute
    {
        return Attribute::make(set: fn (mixed $value): ?string => filled($value) ? mb_strtolower(trim((string) $value)) : null);
    }

    protected function nameEn(): Attribute
    {
        return Attribute::make(set: fn (mixed $value): string => trim((string) $value));
    }

    protected function nameAr(): Attribute
    {
        return Attribute::make(set: fn (mixed $value): string => trim((string) $value));
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
