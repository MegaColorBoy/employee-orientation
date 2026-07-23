<?php

use App\Actions\OperationalRecipients\SaveOperationalRecipient;
use App\Enums\UserRoleName;
use App\Filament\Admin\Resources\OperationalRecipients\OperationalRecipientResource;
use App\Filament\Admin\Resources\OperationalRecipients\Pages\CreateOperationalRecipient;
use App\Filament\Admin\Resources\OperationalRecipients\Pages\EditOperationalRecipient;
use App\Filament\Admin\Resources\Presenters\Pages\CreatePresenter;
use App\Filament\Admin\Resources\Presenters\Pages\EditPresenter;
use App\Filament\Admin\Resources\Presenters\PresenterResource;
use App\Models\OperationalRecipient;
use App\Models\Presenter;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->superAdmin = User::factory()->create();
    $this->superAdmin->assignRole(UserRoleName::SuperAdmin->value);
    $this->programmeAdmin = User::factory()->create();
    $this->programmeAdmin->assignRole(UserRoleName::ProgrammeAdmin->value);
});

test('administrators maintain normalized bilingual presenters without hard deletion', function () {
    $this->actingAs($this->programmeAdmin);

    Livewire::test(CreatePresenter::class)->fillForm([
        'employee_id' => ' emp-10/a ',
        'name_en' => 'Amina Presenter',
        'name_ar' => 'أمينة المقدمة',
        'email' => 'AMINA@EXAMPLE.TEST',
        'is_active' => true,
    ])->call('create')->assertHasNoFormErrors()->assertNotified();

    $presenter = Presenter::query()->sole();
    expect($presenter->employee_id)->toBe('EMP-10/A')
        ->and($presenter->email)->toBe('amina@example.test')
        ->and($this->programmeAdmin->can('forceDelete', $presenter))->toBeFalse();

    Livewire::test(EditPresenter::class, ['record' => $presenter->id])
        ->callAction(DeleteAction::class)->assertNotified();
    expect($presenter->fresh()->trashed())->toBeTrue()
        ->and($presenter->fresh()->is_active)->toBeFalse();

    Livewire::test(EditPresenter::class, ['record' => $presenter->id])
        ->callAction(RestoreAction::class)->assertNotified();
    expect($presenter->fresh()->trashed())->toBeFalse()
        ->and($presenter->fresh()->is_active)->toBeFalse();
});

test('representatives cannot access presenter management', function () {
    $representative = User::factory()->create();
    $representative->assignRole(UserRoleName::DepartmentRepresentative->value);

    $this->actingAs($representative)
        ->get(PresenterResource::getUrl('index'))
        ->assertForbidden();
});

test('only super administrators can manage operational recipients', function () {
    $this->actingAs($this->programmeAdmin)
        ->get(OperationalRecipientResource::getUrl('index'))
        ->assertForbidden();

    $this->actingAs($this->superAdmin);
    Livewire::test(CreateOperationalRecipient::class)->fillForm([
        'email' => ' OPERATIONS@EXAMPLE.TEST ',
        'is_active' => true,
    ])->call('create')->assertHasNoFormErrors()->assertNotified();

    $recipient = OperationalRecipient::query()->sole();
    expect($recipient->email)->toBe('operations@example.test')
        ->and($recipient->created_by)->toBe($this->superAdmin->id)
        ->and($this->programmeAdmin->can('viewAny', OperationalRecipient::class))->toBeFalse()
        ->and($this->superAdmin->can('viewAny', OperationalRecipient::class))->toBeTrue();

    Livewire::test(EditOperationalRecipient::class, ['record' => $recipient->id])
        ->callAction(DeleteAction::class)->assertNotified();
    expect($recipient->fresh()->trashed())->toBeTrue()
        ->and($recipient->fresh()->is_active)->toBeFalse();
});

test('no more than fifty operational recipients can be active', function () {
    $this->actingAs($this->superAdmin);
    OperationalRecipient::factory()->count(50)->create(['is_active' => true]);

    expect(fn () => app(SaveOperationalRecipient::class)->handle([
        'email' => 'recipient-51@example.test',
        'is_active' => true,
    ], $this->superAdmin))->toThrow(ValidationException::class);

    $inactive = app(SaveOperationalRecipient::class)->handle([
        'email' => 'inactive@example.test',
        'is_active' => false,
    ], $this->superAdmin);
    expect($inactive->is_active)->toBeFalse();
});

test('a stale recipient model cannot bypass the active recipient limit', function () {
    $this->actingAs($this->superAdmin);
    $recipient = OperationalRecipient::factory()->create(['is_active' => true]);
    OperationalRecipient::factory()->count(49)->create(['is_active' => true]);
    $staleRecipient = $recipient->fresh();

    app(SaveOperationalRecipient::class)->handle([
        'email' => $recipient->email,
        'is_active' => false,
    ], $this->superAdmin, $recipient);
    app(SaveOperationalRecipient::class)->handle([
        'email' => 'replacement@example.test',
        'is_active' => true,
    ], $this->superAdmin);

    expect(fn () => app(SaveOperationalRecipient::class)->handle([
        'email' => $staleRecipient->email,
        'is_active' => true,
    ], $this->superAdmin, $staleRecipient))->toThrow(ValidationException::class)
        ->and(OperationalRecipient::query()->where('is_active', true)->count())->toBe(50);
});

test('operational recipient audits contain identifiers but not addresses', function () {
    $this->actingAs($this->superAdmin);
    $recipient = app(SaveOperationalRecipient::class)->handle([
        'email' => 'private-recipient@example.test',
        'is_active' => true,
    ], $this->superAdmin);

    $activity = Activity::query()->where('event', 'operational_recipient_created')->sole();
    expect($activity->subject_id)->toBe($recipient->id)
        ->and($activity->properties->toJson())->not->toContain('private-recipient@example.test');
});
