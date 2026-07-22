<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\PermissionName;
use App\Notifications\ResetPassword;
use App\Support\LocalAuthentication;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable([
    'name',
    'username',
    'email',
    'password',
    'oidc_issuer',
    'oidc_subject',
    'department_id',
    'is_active',
    'local_login_enabled',
    'invited_at',
    'invitation_sent_at',
    'invitation_accepted_at',
    'last_login_at',
    'last_local_login_at',
    'last_oidc_login_at',
    'created_by',
    'updated_by',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    public function sendPasswordResetNotification($token): void
    {
        if (! app(LocalAuthentication::class)->userIsEligible($this)) {
            return;
        }

        $this->notify(new ResetPassword($token, app()->getLocale()));
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'admin'
            && $this->is_active
            && ! $this->trashed()
            && $this->can(PermissionName::AccessAdminPanel->value);
    }

    public function hasPendingInvitation(): bool
    {
        return $this->invited_at !== null && $this->invitation_accepted_at === null;
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class)->withTrashed();
    }

    public function submittedOrientationSessions(): HasMany
    {
        return $this->hasMany(OrientationSession::class, 'submitted_by_user_id');
    }

    public function representedOrientationSessions(): HasMany
    {
        return $this->hasMany(OrientationSession::class, 'representative_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(self::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(self::class, 'updated_by');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'local_login_enabled' => 'boolean',
            'invited_at' => 'datetime',
            'invitation_sent_at' => 'datetime',
            'invitation_accepted_at' => 'datetime',
            'last_login_at' => 'datetime',
            'last_local_login_at' => 'datetime',
            'last_oidc_login_at' => 'datetime',
        ];
    }
}
