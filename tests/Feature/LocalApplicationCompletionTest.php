<?php

use App\Actions\Users\SendUserInvitation;
use App\Enums\AuthenticationMode;
use App\Enums\OrientationSessionStatus;
use App\Enums\UserRoleName;
use App\Filament\Admin\Resources\Users\Pages\CreateUser;
use App\Mail\OrientationSessionSubmittedMail;
use App\Mail\UserInvitationMail;
use App\Models\DeliveryMethod;
use App\Models\Department;
use App\Models\OperationalRecipient;
use App\Models\OrientationProgramme;
use App\Models\OrientationSession;
use App\Models\Presenter;
use App\Models\SessionDuration;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

test('the complete local application workflow retains its operational evidence', function () {
    config([
        'authentication.mode' => AuthenticationMode::Local->value,
        'authentication.local_login_route_enabled' => true,
    ]);
    Mail::fake();
    $this->seed(RoleAndPermissionSeeder::class);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $administratorPassword = 'Administrator-password-2026!';
    $administrator = User::factory()->create([
        'email' => 'administrator@example.test',
        'password' => Hash::make($administratorPassword),
    ]);
    $administrator->assignRole(UserRoleName::ProgrammeAdmin->value);
    $department = Department::factory()->create(['title_en' => 'People Department']);
    $programme = OrientationProgramme::factory()->open()->create(['title_en' => '2026 Orientation']);
    $duration = SessionDuration::factory()->create(['title_en' => 'One hour']);
    $deliveryMethod = DeliveryMethod::factory()->create(['title_en' => 'In person']);
    $presenter = Presenter::factory()->create(['name_en' => 'Amina Presenter']);
    $operationalRecipient = OperationalRecipient::factory()->create([
        'email' => 'operations@example.test',
    ]);

    $this->post('/login', [
        'login' => strtoupper($administrator->email),
        'password' => $administratorPassword,
    ])->assertRedirect('/admin');
    $this->assertAuthenticatedAs($administrator);

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'People Representative',
            'username' => 'people.rep',
            'email' => 'representative@example.test',
            'role' => UserRoleName::DepartmentRepresentative->value,
            'department_id' => $department->id,
            'is_active' => true,
            'local_login_enabled' => true,
            'password' => 'Temporary-password-2026!',
            'password_confirmation' => 'Temporary-password-2026!',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $representative = User::query()->where('username', 'people.rep')->firstOrFail();
    app(SendUserInvitation::class)->invite($representative, $administrator);

    $invitationMail = null;
    Mail::assertQueued(UserInvitationMail::class, function (UserInvitationMail $mail) use (&$invitationMail, $representative): bool {
        if (! $mail->hasTo($representative->email)) {
            return false;
        }

        $invitationMail = $mail;

        return true;
    });
    expect($invitationMail)->toBeInstanceOf(UserInvitationMail::class);

    $invitationPath = parse_url($invitationMail->setupUrl, PHP_URL_PATH);
    expect($invitationPath)->toBeString();
    $invitationToken = basename($invitationPath);
    $representativePassword = 'Representative-password-2026!';

    $this->post('/logout')->assertRedirect('/');
    $this->post(route('invitation.password.store', $invitationToken), [
        'email' => $representative->email,
        'password' => $representativePassword,
        'password_confirmation' => $representativePassword,
    ])->assertRedirect('/login');

    $this->post('/login', [
        'login' => strtoupper($representative->username),
        'password' => $representativePassword,
    ])->assertRedirect('/orientation');
    $this->assertAuthenticatedAs($representative);

    $draft = [
        'presenter_ids' => [$presenter->id],
        'topics' => "Welcome\nWorkplace policies",
        'session_duration_id' => $duration->id,
        'custom_duration' => null,
        'delivery_method_id' => $deliveryMethod->id,
    ];

    $this->post('/orientation/draft', $draft)
        ->assertRedirect('/orientation')
        ->assertSessionHasNoErrors();

    $session = OrientationSession::query()->sole();
    expect($session->status)->toBe(OrientationSessionStatus::Draft)
        ->and($session->representative_name)->toBeNull()
        ->and($session->presenterNames('en'))->toBe('Amina Presenter');
    $this->get('/orientation')
        ->assertOk()
        ->assertSee('Amina Presenter')
        ->assertSee('Workplace policies');

    $this->post('/orientation/submit', $draft)
        ->assertRedirect('/orientation')
        ->assertSessionHasNoErrors();

    $session->refresh();
    expect($session->status)->toBe(OrientationSessionStatus::Submitted)
        ->and($session->submitted_by_user_id)->toBe($representative->id);
    $this->get('/orientation/print')
        ->assertOk()
        ->assertSee('Amina Presenter')
        ->assertSee('2026 Orientation')
        ->assertSee('People Department');

    Mail::assertQueued(OrientationSessionSubmittedMail::class, function (OrientationSessionSubmittedMail $mail) use ($operationalRecipient, $session): bool {
        return $mail->hasTo($operationalRecipient->email)
            && str_contains($mail->sessionUrl, "/orientation-sessions/{$session->id}");
    });

    $this->post('/logout')->assertRedirect('/');
    $this->post('/login', [
        'login' => $administrator->email,
        'password' => $administratorPassword,
    ])->assertRedirect('/admin');
    $this->assertAuthenticatedAs($administrator);

    $this->get(route('filament.admin.resources.orientation-sessions.view', $session))
        ->assertOk()
        ->assertSee('Amina Presenter')
        ->assertSee('Workplace policies');
    $this->get(route('admin.orientation-sessions.print', $session))
        ->assertOk()
        ->assertSee('Amina Presenter')
        ->assertSee('People Department');

    $administrator->refresh();
    $representative->refresh();

    expect($administrator->hasRole(UserRoleName::ProgrammeAdmin->value))->toBeTrue()
        ->and($representative->hasRole(UserRoleName::DepartmentRepresentative->value))->toBeTrue()
        ->and($representative->department_id)->toBe($department->id)
        ->and($representative->invitation_accepted_at)->not->toBeNull()
        ->and($administrator->last_local_login_at)->not->toBeNull()
        ->and($representative->last_local_login_at)->not->toBeNull()
        ->and($administrator->oidc_issuer)->toBeNull()
        ->and($administrator->oidc_subject)->toBeNull()
        ->and($administrator->last_oidc_login_at)->toBeNull()
        ->and($representative->oidc_issuer)->toBeNull()
        ->and($representative->oidc_subject)->toBeNull()
        ->and($representative->last_oidc_login_at)->toBeNull();

    expect(Activity::query()->where('event', 'user_created')->where('subject_id', $representative->id)->exists())->toBeTrue()
        ->and(Activity::query()->where('event', 'user_invitation_queued')->where('subject_id', $representative->id)->exists())->toBeTrue()
        ->and(Activity::query()->where('event', 'user_invitation_accepted')->where('causer_id', $representative->id)->exists())->toBeTrue()
        ->and(Activity::query()->where('event', 'orientation_session_draft_saved')->where('subject_id', $session->id)->exists())->toBeTrue()
        ->and(Activity::query()->where('event', 'orientation_session_submitted')->where('subject_id', $session->id)->exists())->toBeTrue()
        ->and(Activity::query()->where('event', 'local_login')->where('causer_id', $administrator->id)->count())->toBe(2)
        ->and(Activity::query()->where('event', 'local_login')->where('causer_id', $representative->id)->count())->toBe(1);
});
