<?php

namespace App\Console\Commands;

use App\Enums\PermissionName;
use App\Enums\UserRoleName;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class CreateSuperAdministrator extends Command
{
    protected $signature = 'app:create-super-admin
        {--name= : Full name}
        {--email= : Email address}
        {--username= : Login username}
        {--password= : Password; omit this option to enter it securely}';

    protected $description = 'Create the initial local super administrator';

    public function handle(): int
    {
        $role = Role::query()
            ->where('name', UserRoleName::SuperAdmin->value)
            ->where('guard_name', 'web')
            ->first();

        if (! $role || ! $role->hasAllPermissions(array_column(PermissionName::cases(), 'value'))) {
            $this->components->error('Roles and permissions must be seeded before creating a super administrator.');

            return self::FAILURE;
        }

        $passwordOption = $this->option('password');
        $password = is_string($passwordOption) && $passwordOption !== ''
            ? $passwordOption
            : $this->secret('Password');
        $passwordConfirmation = is_string($passwordOption) && $passwordOption !== ''
            ? $passwordOption
            : $this->secret('Confirm password');

        $data = [
            'name' => trim((string) ($this->option('name') ?: $this->ask('Full name'))),
            'email' => Str::lower(trim((string) ($this->option('email') ?: $this->ask('Email address')))),
            'username' => Str::lower(trim((string) ($this->option('username') ?: $this->ask('Username')))),
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class)],
            'username' => ['required', 'string', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'string', Password::default(), 'confirmed'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        DB::transaction(function () use ($data, $role): void {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'username' => $data['username'],
                'password' => $data['password'],
                'is_active' => true,
                'local_login_enabled' => true,
            ]);

            $user->syncRoles([$role]);
        });

        $this->components->info('Super administrator created successfully.');

        return self::SUCCESS;
    }
}
