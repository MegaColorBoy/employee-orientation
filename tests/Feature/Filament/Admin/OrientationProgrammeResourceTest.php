<?php

use App\Enums\ProgrammeStatus;
use App\Enums\UserRoleName;
use App\Filament\Admin\Resources\OrientationProgrammes\Pages\CreateOrientationProgramme;
use App\Filament\Admin\Resources\OrientationProgrammes\Pages\EditOrientationProgramme;
use App\Filament\Admin\Resources\OrientationProgrammes\Pages\ListOrientationProgrammes;
use App\Filament\Admin\Widgets\ActiveProgrammeWidget;
use App\Models\OrientationProgramme;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $this->administrator = User::factory()->create();
    $this->administrator->assignRole(UserRoleName::ProgrammeAdmin->value);
    $this->actingAs($this->administrator);
});

test('an administrator can create a bilingual draft programme', function () {
    Livewire::test(CreateOrientationProgramme::class)
        ->fillForm([
            'title_en' => 'Autumn Orientation Programme',
            'title_ar' => 'برنامج التعريف الخريفي',
            'submission_opens_at' => '2026-09-01 09:00:00',
            'submission_closes_at' => '2026-09-15 17:00:00',
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $programme = OrientationProgramme::query()->where('title_en', 'Autumn Orientation Programme')->firstOrFail();

    expect($programme->status)->toBe(ProgrammeStatus::Draft)
        ->and($programme->created_by)->toBe($this->administrator->id)
        ->and($programme->updated_by)->toBe($this->administrator->id);
});

test('programme forms validate bilingual titles and date ordering', function () {
    Livewire::test(CreateOrientationProgramme::class)
        ->fillForm([
            'title_en' => null,
            'title_ar' => null,
            'submission_opens_at' => '2026-09-15 17:00:00',
            'submission_closes_at' => '2026-09-01 09:00:00',
        ])
        ->call('create')
        ->assertHasFormErrors([
            'title_en' => 'required',
            'title_ar' => 'required',
            'submission_opens_at' => 'before',
            'submission_closes_at' => 'after',
        ]);
});

test('programme forms provide localized lifecycle and submission guidance', function () {
    app()->setLocale('ar');

    Livewire::test(CreateOrientationProgramme::class)
        ->assertSee(__('admin.forms.programmes.sections.details'))
        ->assertSee(__('admin.forms.programmes.helpers.status'))
        ->assertSee(__('admin.forms.programmes.sections.submission_window'))
        ->assertSee(__('admin.forms.programmes.descriptions.submission_window'));
});

test('an administrator can list edit delete and restore a draft programme', function () {
    $programme = OrientationProgramme::factory()->create();

    Livewire::test(ListOrientationProgrammes::class)
        ->assertCanSeeTableRecords([$programme]);

    Livewire::test(EditOrientationProgramme::class, ['record' => $programme->id])
        ->fillForm(['title_en' => 'Updated Programme'])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    expect($programme->refresh()->title_en)->toBe('Updated Programme')
        ->and($programme->updated_by)->toBe($this->administrator->id);

    Livewire::test(EditOrientationProgramme::class, ['record' => $programme->id])
        ->callAction(DeleteAction::class)
        ->assertNotified();
    $this->assertSoftDeleted($programme);

    Livewire::test(EditOrientationProgramme::class, ['record' => $programme->id])
        ->callAction(RestoreAction::class)
        ->assertNotified();

    expect($programme->fresh()->trashed())->toBeFalse();
});

test('representatives cannot access programme administration', function () {
    $representative = User::factory()->create();
    $representative->assignRole(UserRoleName::DepartmentRepresentative->value);
    $this->actingAs($representative);

    $this->get('/admin/orientation-programmes')->assertForbidden();
});

test('an administrator can run lifecycle actions from the programme table', function () {
    $programme = OrientationProgramme::factory()->create();

    $component = Livewire::test(ListOrientationProgrammes::class);

    $component->callAction(TestAction::make('open')->table($programme))->assertNotified();
    expect($programme->refresh()->status)->toBe(ProgrammeStatus::Open);

    $component->callAction(TestAction::make('close')->table($programme))->assertNotified();
    expect($programme->refresh()->status)->toBe(ProgrammeStatus::Closed);

    $component->callAction(TestAction::make('archive')->table($programme))->assertNotified();
    expect($programme->refresh()->status)->toBe(ProgrammeStatus::Archived);
});

test('opening a second programme fails safely in Filament', function () {
    OrientationProgramme::factory()->open()->create();
    $draft = OrientationProgramme::factory()->create();

    Livewire::test(ListOrientationProgrammes::class)
        ->callAction(TestAction::make('open')->table($draft))
        ->assertNotified('Programme transition failed');

    expect($draft->refresh()->status)->toBe(ProgrammeStatus::Draft);
});

test('the dashboard widget shows the active programme and window', function () {
    $programme = OrientationProgramme::factory()->open()->create([
        'title_en' => 'Current Orientation Programme',
    ]);

    Livewire::test(ActiveProgrammeWidget::class)
        ->assertSee('Current Orientation Programme')
        ->assertSee('The submission window is currently open.')
        ->assertSee($programme->submission_opens_at->format('M j, Y H:i'))
        ->assertSee($programme->submission_closes_at->format('M j, Y H:i'));
});

test('the dashboard widget handles the absence of an open programme', function () {
    Livewire::test(ActiveProgrammeWidget::class)
        ->assertSee('Open programme')
        ->assertSee('None');
});

test('an accidentally opened programme can be reverted and deleted', function () {
    $programme = OrientationProgramme::factory()->open()->create();

    $component = Livewire::test(ListOrientationProgrammes::class);

    $component
        ->callAction(TestAction::make('revertToDraft')->table($programme))
        ->assertNotified();

    expect($programme->refresh()->status)->toBe(ProgrammeStatus::Draft);

    $component
        ->callAction(TestAction::make('delete')->table($programme))
        ->assertNotified();

    $this->assertSoftDeleted($programme);
});
