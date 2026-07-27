<?php

namespace App\Filament\Admin\Pages\Auth;

use App\Enums\AuthenticationMethod;
use App\Enums\AuthenticationMode;
use App\Enums\UserRoleName;
use App\Models\User;
use App\Support\LocalAuthentication;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use SensitiveParameter;

class Login extends BaseLogin
{
    public function authenticate(): ?LoginResponse
    {
        if (! app(LocalAuthentication::class)->isAvailable()) {
            $this->throwFailureValidationException();
        }

        $response = parent::authenticate();

        if ($response === null) {
            return null;
        }

        $user = auth()->user();

        if (! $user instanceof User) {
            return $response;
        }

        $loggedInAt = now();

        $user->forceFill([
            'last_login_at' => $loggedInAt,
            'last_local_login_at' => $loggedInAt,
        ])->saveQuietly();

        activity('authentication')
            ->causedBy($user)
            ->event('local_login')
            ->withProperty('method', AuthenticationMethod::Local->value)
            ->log('User logged in locally');

        return $response;
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label(__('auth.fields.login'))
            ->required()
            ->autocomplete('username')
            ->autofocus();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        $login = Str::lower(trim((string) $data['email']));

        return [
            'login' => function (Builder $query) use ($login): void {
                $query->where(function (Builder $query) use ($login): void {
                    $query->whereRaw('LOWER(email) = ?', [$login])
                        ->orWhereRaw('LOWER(username) = ?', [$login]);
                })->where('is_active', true)
                    ->where('local_login_enabled', true);

                if (AuthenticationMode::tryFrom((string) config('authentication.mode')) === AuthenticationMode::Oidc) {
                    $query->whereHas('roles', fn (Builder $roleQuery) => $roleQuery->where('name', UserRoleName::SuperAdmin->value));
                }
            },
            'password' => $data['password'],
        ];
    }
}
