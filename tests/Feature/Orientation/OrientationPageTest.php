<?php

use App\Enums\UserRoleName;
use App\Models\DeliveryMethod;
use App\Models\Department;
use App\Models\OrientationProgramme;
use App\Models\OrientationSession;
use App\Models\Presenter;
use App\Models\SessionDuration;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
});

function representative(array $attributes = []): User
{
    $user = User::factory()->create($attributes);
    $user->assignRole(UserRoleName::DepartmentRepresentative->value);

    return $user;
}

test('a representative without a department sees the assignment state', function () {
    $user = representative();

    $this->actingAs($user)
        ->get('/orientation')
        ->assertOk()
        ->assertSee('/images/moca-logo.png', false)
        ->assertSee('/vendor/sweetalert2/11.26.25/sweetalert2.min.css', false)
        ->assertSee('/vendor/sweetalert2/11.26.25/sweetalert2.all.min.js', false)
        ->assertSee('Department assignment required');
});

test('a representative sees when no programme is open', function () {
    $user = representative(['department_id' => Department::factory()]);

    $this->actingAs($user)
        ->get('/orientation')
        ->assertOk()
        ->assertSee('No open programme');
});

test('the page distinguishes scheduled active and elapsed windows', function (string $factoryState, string $message) {
    $user = representative(['department_id' => Department::factory()]);

    match ($factoryState) {
        'scheduled' => OrientationProgramme::factory()->open()->create([
            'submission_opens_at' => now()->addDay(),
            'submission_closes_at' => now()->addWeek(),
        ]),
        'active' => OrientationProgramme::factory()->open()->create(),
        'elapsed' => OrientationProgramme::factory()->open()->create([
            'submission_opens_at' => now()->subWeek(),
            'submission_closes_at' => now()->subDay(),
        ]),
    };

    $this->actingAs($user)
        ->get('/orientation')
        ->assertOk()
        ->assertSee($message);
})->with([
    'scheduled' => ['scheduled', 'Submission window has not started'],
    'active' => ['active', 'Ready to begin'],
    'elapsed' => ['elapsed', 'Submission window is closed'],
]);

test('the page loads the session for the authenticated department only', function () {
    $user = representative(['department_id' => Department::factory()]);
    $programme = OrientationProgramme::factory()->open()->create();
    OrientationSession::factory()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $user->department_id,
    ]);
    OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
    ]);

    $this->actingAs($user)
        ->get('/orientation')
        ->assertOk()
        ->assertSee('Draft available')
        ->assertDontSee('Session submitted');
});

test('a submitted department session is displayed as read only', function () {
    $user = representative(['department_id' => Department::factory()]);
    $programme = OrientationProgramme::factory()->open()->create();
    OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $user->department_id,
    ]);

    $this->actingAs($user)
        ->get('/orientation')
        ->assertOk()
        ->assertSee('Session submitted')
        ->assertSee('read-only');
});

test('a representative can switch to Arabic with rtl presentation', function () {
    $user = representative(['department_id' => Department::factory()->create([
        'title_en' => 'Digital Transformation',
        'title_ar' => 'التحول الرقمي',
    ])]);
    OrientationProgramme::factory()->open()->create([
        'title_en' => 'Current Programme',
        'title_ar' => 'البرنامج الحالي',
    ]);
    Presenter::factory()->create([
        'employee_id' => 'EMP-100',
        'name_en' => 'Amina Presenter',
        'name_ar' => 'أمينة مقدمة الجلسة',
    ]);

    $this->actingAs($user)
        ->from('/orientation')
        ->post('/locale/ar')
        ->assertRedirect('/orientation')
        ->assertSessionHas('locale', 'ar');

    $this->get('/orientation')
        ->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSee('<bdi dir="auto">التحول الرقمي</bdi>', false)
        ->assertSee('id="presenter_ids" name="presenter_ids[]" class="control" multiple', false)
        ->assertSee('أمينة مقدمة الجلسة (EMP-100)')
        ->assertSee('id="topics" name="topics" class="control"', false)
        ->assertSee('placeholder="أدخل موضوعاً واحداً في كل سطر" dir="auto" required', false)
        ->assertSee('id="custom_duration"', false)
        ->assertSee('dir="auto"', false)
        ->assertSee('مساحة عمل جلسة تعريف الإدارة')
        ->assertSee('التحول الرقمي')
        ->assertSee('البرنامج الحالي')
        ->assertSee('مقدمو الجلسة');
});

test('unsupported locales are rejected', function () {
    $user = representative();

    $this->actingAs($user)->post('/locale/fr')->assertNotFound();
});

test('the form lists active references and preserves a selected inactive reference', function () {
    $user = representative(['department_id' => Department::factory()]);
    $programme = OrientationProgramme::factory()->open()->create();
    $activeDuration = SessionDuration::factory()->create(['title_en' => 'Active duration', 'is_active' => true]);
    $inactiveDuration = SessionDuration::factory()->inactive()->create(['title_en' => 'Historical duration']);
    $inactiveMethod = DeliveryMethod::factory()->inactive()->create(['title_en' => 'Hidden method']);
    $activePresenter = Presenter::factory()->create(['name_en' => 'Active presenter']);
    $inactivePresenter = Presenter::factory()->create(['name_en' => 'Historical presenter', 'is_active' => false]);
    $session = OrientationSession::factory()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $user->department_id,
        'session_duration_id' => $inactiveDuration->id,
    ]);
    $session->presenters()->attach($inactivePresenter, [
        'presenter_employee_id' => $inactivePresenter->employee_id,
        'presenter_name_en' => $inactivePresenter->name_en,
        'presenter_name_ar' => $inactivePresenter->name_ar,
    ]);

    $this->actingAs($user)
        ->get('/orientation')
        ->assertOk()
        ->assertSee('Active duration')
        ->assertSee('Historical duration')
        ->assertDontSee('Hidden method')
        ->assertSee('Active presenter')
        ->assertSee('Historical presenter')
        ->assertSee('vendor/slim-select/4.0.7/slimselect.min.css', false)
        ->assertSee('vendor/slim-select/4.0.7/slimselect.min.js', false);
});
