<?php

use App\Enums\UserRoleName;
use App\Filament\Admin\Resources\DeliveryMethods\Pages\ListDeliveryMethods;
use App\Filament\Admin\Resources\SessionDurations\Pages\ListSessionDurations;
use App\Models\DeliveryMethod;
use App\Models\Department;
use App\Models\OrientationProgramme;
use App\Models\SessionDuration;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->administrator = User::factory()->create();
    $this->administrator->assignRole(UserRoleName::ProgrammeAdmin->value);
    $this->actingAs($this->administrator);
});

test('administrative model changes are audited without changed values', function () {
    $department = Department::factory()->create(['title_en' => 'Original Department']);
    $department->update(['title_en' => 'Sensitive Updated Department']);
    $department->delete();
    $department->restore();

    $programme = OrientationProgramme::factory()->create();
    $duration = SessionDuration::factory()->create();
    $method = DeliveryMethod::factory()->create();

    expect(Activity::query()->where('event', 'department_created')->exists())->toBeTrue()
        ->and(Activity::query()->where('event', 'department_deleted')->exists())->toBeTrue()
        ->and(Activity::query()->where('event', 'department_restored')->exists())->toBeTrue()
        ->and(Activity::query()->where('event', 'orientation_programme_created')->where('subject_id', $programme->id)->exists())->toBeTrue()
        ->and(Activity::query()->where('event', 'session_duration_created')->where('subject_id', $duration->id)->exists())->toBeTrue()
        ->and(Activity::query()->where('event', 'delivery_method_created')->where('subject_id', $method->id)->exists())->toBeTrue();

    $update = Activity::query()->where('event', 'department_updated')->firstOrFail();

    expect($update->causer_id)->toBe($this->administrator->id)
        ->and($update->properties->get('changed_fields'))->toContain('title_en')
        ->and($update->properties->toJson())->not->toContain('Sensitive Updated Department');
});

test('reference reordering records ids without reference values', function () {
    $durations = SessionDuration::factory()->count(2)->create();
    $methods = DeliveryMethod::factory()->count(2)->create();

    Livewire::test(ListSessionDurations::class)
        ->call('reorderTable', $durations->pluck('id')->reverse()->values()->all());
    Livewire::test(ListDeliveryMethods::class)
        ->call('reorderTable', $methods->pluck('id')->reverse()->values()->all());

    $durationActivity = Activity::query()->where('event', 'session_durations_reordered')->sole();
    $methodActivity = Activity::query()->where('event', 'delivery_methods_reordered')->sole();

    expect($durationActivity->properties->get('record_ids'))->toHaveCount(2)
        ->and($methodActivity->properties->get('record_ids'))->toHaveCount(2)
        ->and($durationActivity->properties->toJson())->not->toContain($durations->first()->title_en)
        ->and($methodActivity->properties->toJson())->not->toContain($methods->first()->title_en);
});
