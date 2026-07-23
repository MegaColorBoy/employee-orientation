<?php

use App\Enums\OrientationSessionStatus;
use App\Enums\PermissionName;
use App\Enums\UserRoleName;
use App\Filament\Admin\Resources\OrientationSessions\Exports\OrientationSessionExporter;
use App\Filament\Admin\Resources\OrientationSessions\Pages\ListOrientationSessions;
use App\Models\Department;
use App\Models\OrientationProgramme;
use App\Models\OrientationSession;
use App\Models\Presenter;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Actions\Exports\Models\Export;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use League\Csv\Reader;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

function attachExportPresenter(OrientationSession $session, array $attributes): Presenter
{
    $presenter = Presenter::factory()->create($attributes);
    $session->presenters()->attach($presenter, [
        'presenter_employee_id' => $presenter->employee_id,
        'presenter_name_en' => $presenter->name_en,
        'presenter_name_ar' => $presenter->name_ar,
    ]);

    return $presenter;
}

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Storage::fake('local');
    config(['queue.default' => 'sync']);

    $this->administrator = User::factory()->create();
    $this->administrator->assignRole(UserRoleName::ProgrammeAdmin->value);
    $this->actingAs($this->administrator);
});

/** @return array{headers: list<string>, records: list<array<string, string>>} */
function parsedOrientationExport(Export $export): array
{
    $disk = Storage::disk($export->file_disk);
    $directory = $export->getFileDirectory();
    $rows = collect($disk->allFiles($directory))
        ->reject(fn (string $path): bool => str_ends_with($path, 'headers.csv'))
        ->sort()
        ->map(fn (string $path): string => $disk->get($path))
        ->implode('');
    $content = $disk->get($directory.'/headers.csv').$rows;
    $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
    $reader = Reader::createFromString($content);
    $reader->setHeaderOffset(0);

    return [
        'headers' => $reader->getHeader(),
        'records' => array_values(iterator_to_array($reader->getRecords())),
    ];
}

function orientationExportUrl(Export $export, string $format = 'csv'): string
{
    return URL::signedRoute('filament.exports.download', [
        'authGuard' => 'web',
        'export' => $export,
        'format' => $format,
    ], absolute: false);
}

function downloadableOrientationExport(User $owner): Export
{
    $export = Export::query()->create([
        'completed_at' => now(),
        'file_disk' => 'local',
        'file_name' => 'orientation-sessions-test',
        'exporter' => OrientationSessionExporter::class,
        'processed_rows' => 1,
        'successful_rows' => 1,
        'total_rows' => 1,
        'user_id' => $owner->id,
    ]);
    Storage::disk('local')->put($export->getFileDirectory().'/headers.csv', "Name\n");
    Storage::disk('local')->put($export->getFileDirectory().'/0000000000000001.csv', "Test\n");

    return $export;
}

test('an administrator exports the approved CSV schema with safe content', function () {
    $programme = OrientationProgramme::factory()->create(['title_en' => '=Programme']);
    $department = Department::factory()->create(['title_en' => 'People Department']);
    $session = OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $department->id,
        'representative_name' => null,
        'topics' => "@Formula\nPolicy, benefits",
        'custom_duration' => '=75 minutes',
    ]);
    attachExportPresenter($session, ['name_en' => '+Presenter']);

    Livewire::test(ListOrientationSessions::class)
        ->assertActionVisible(TestAction::make('export')->table())
        ->callAction(TestAction::make('export')->table());

    $export = Export::query()->sole();
    $csv = parsedOrientationExport($export);

    expect($export->user_id)->toBe($this->administrator->id)
        ->and($export->exporter)->toBe(OrientationSessionExporter::class)
        ->and($export->file_disk)->toBe('local')
        ->and($export->file_name)->toStartWith('orientation-sessions-')
        ->and($export->total_rows)->toBe(1)
        ->and($export->processed_rows)->toBe(1)
        ->and($export->successful_rows)->toBe(1)
        ->and($export->completed_at)->not->toBeNull()
        ->and($csv['headers'])->toBe([
            'Programme',
            'Department',
            'Presenter',
            'Topics',
            'Duration',
            'Delivery method',
            'Status',
            'Submitted by',
            'Submitted at',
        ])
        ->and($csv['records'])->toHaveCount(1)
        ->and($csv['records'][0]['Programme'])->toBe("'=Programme")
        ->and($csv['records'][0]['Presenter'])->toBe("'+Presenter")
        ->and($csv['records'][0]['Topics'])->toBe("'@Formula\nPolicy, benefits")
        ->and($csv['records'][0]['Status'])->toBe('Submitted');

    $header = Storage::disk('local')->get($export->getFileDirectory().'/headers.csv');
    expect(bin2hex(substr($header, 0, 3)))->toBe('efbbbf');

    $activity = Activity::query()->where('event', 'orientation_sessions_exported')->sole();
    expect($activity->causer_id)->toBe($this->administrator->id)
        ->and($activity->properties->get('format'))->toBe('csv')
        ->and($activity->properties->get('row_count'))->toBe(1)
        ->and($activity->properties->toArray())->not->toHaveKeys(['topics', 'presenter', 'csv']);
});

test('exports honor the current programme status and search filters', function () {
    $programme = OrientationProgramme::factory()->create();
    $matching = OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
        'representative_name' => null,
    ]);
    attachExportPresenter($matching, ['name_en' => 'Matching Presenter']);
    OrientationSession::factory()->create([
        'orientation_programme_id' => $programme->id,
        'representative_name' => 'Matching Draft',
    ]);
    OrientationSession::factory()->submitted()->create([
        'representative_name' => 'Other Presenter',
    ]);

    Livewire::test(ListOrientationSessions::class)
        ->filterTable('orientation_programme_id', $programme)
        ->filterTable('status', OrientationSessionStatus::Submitted)
        ->searchTable('Matching Presenter')
        ->callAction(TestAction::make('export')->table());

    $export = Export::query()->sole();
    $csv = parsedOrientationExport($export);

    expect($csv['records'])->toHaveCount(1)
        ->and($csv['records'][0]['Presenter'])->toBe('Matching Presenter');

    $activity = Activity::query()->where('event', 'orientation_sessions_exported')->sole();
    expect(data_get($activity->properties->all(), 'filters.programme_id'))->toBe($programme->id)
        ->and(data_get($activity->properties->all(), 'filters.status'))->toBe(OrientationSessionStatus::Submitted->value)
        ->and($activity->properties->get('search_applied'))->toBeTrue()
        ->and($activity->properties->toArray())->not->toHaveKey('search');
});

test('the deletion filter exports legacy presenter fallback values', function (bool $filter, array $expected) {
    $active = OrientationSession::factory()->create(['representative_name' => 'Active Presenter']);
    $deleted = OrientationSession::factory()->create(['representative_name' => 'Deleted Presenter']);
    $deleted->delete();

    Livewire::test(ListOrientationSessions::class)
        ->filterTable('trashed', $filter)
        ->callAction(TestAction::make('export')->table());

    $records = parsedOrientationExport(Export::query()->sole())['records'];
    $presenters = array_column($records, 'Presenter');
    sort($presenters);
    sort($expected);
    expect($presenters)->toBe($expected);
})->with([
    'with deleted' => [true, ['Active Presenter', 'Deleted Presenter']],
    'only deleted' => [false, ['Deleted Presenter']],
]);

test('Arabic exports retain UTF-8 localized headers and values', function () {
    app()->setLocale('ar');
    $programme = OrientationProgramme::factory()->create(['title_ar' => 'البرنامج الإداري']);
    $department = Department::factory()->create(['title_ar' => 'إدارة الاختبار']);
    $session = OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $department->id,
        'representative_name' => null,
    ]);
    attachExportPresenter($session, ['name_ar' => 'مقدم الجلسة']);

    Livewire::test(ListOrientationSessions::class)
        ->callAction(TestAction::make('export')->table());

    $csv = parsedOrientationExport(Export::query()->sole());
    expect($csv['headers'][0])->toBe('البرنامج')
        ->and($csv['records'][0]['البرنامج'])->toBe('البرنامج الإداري')
        ->and($csv['records'][0]['الإدارة'])->toBe('إدارة الاختبار')
        ->and($csv['records'][0]['الحالة'])->toBe('مقدم');
});

test('export requires the dedicated permission and is disabled for no results', function () {
    $viewer = User::factory()->create();
    $viewer->givePermissionTo([
        PermissionName::AccessAdminPanel->value,
        PermissionName::ViewAllOrientationSessions->value,
    ]);
    $this->actingAs($viewer);

    Livewire::test(ListOrientationSessions::class)
        ->assertActionHidden(TestAction::make('export')->table());

    $this->actingAs($this->administrator);
    Livewire::test(ListOrientationSessions::class)
        ->assertActionDisabled(TestAction::make('export')->table());

    expect(Export::query()->exists())->toBeFalse()
        ->and(Activity::query()->where('event', 'orientation_sessions_exported')->exists())->toBeFalse();
});

test('only the export owner can use the signed CSV download', function () {
    OrientationSession::factory()->submitted()->create();
    Livewire::test(ListOrientationSessions::class)
        ->callAction(TestAction::make('export')->table());
    $export = Export::query()->sole();
    $url = orientationExportUrl($export);

    $this->actingAs($this->administrator)
        ->get($url)
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');

    $otherAdministrator = User::factory()->create();
    $otherAdministrator->assignRole(UserRoleName::ProgrammeAdmin->value);
    $this->actingAs($otherAdministrator)
        ->get($url)
        ->assertForbidden();
});

test('export downloads reject unsigned tampered and expired URLs', function () {
    $export = downloadableOrientationExport($this->administrator);

    $this->get(route('filament.exports.download', [
        'authGuard' => 'web',
        'export' => $export,
        'format' => ExportFormat::Csv,
    ], absolute: false))->assertForbidden();

    $this->get(str_replace('format=csv', 'format=xlsx', orientationExportUrl($export)))
        ->assertForbidden();

    $expiredUrl = URL::temporarySignedRoute('filament.exports.download', now()->subMinute(), [
        'authGuard' => 'web',
        'export' => $export,
        'format' => ExportFormat::Csv,
    ], absolute: false);
    $this->get($expiredUrl)->assertForbidden();
});

test('export downloads require an authenticated owner', function () {
    $export = downloadableOrientationExport($this->administrator);
    $url = orientationExportUrl($export);

    auth()->logout();
    $this->get($url)->assertUnauthorized();

    $otherAdministrator = User::factory()->create();
    $otherAdministrator->assignRole(UserRoleName::ProgrammeAdmin->value);
    $this->actingAs($otherAdministrator)->get($url)->assertForbidden();
});

test('export downloads reject deactivated and deleted owners', function (string $state) {
    $export = downloadableOrientationExport($this->administrator);
    $url = orientationExportUrl($export);

    if ($state === 'deactivated') {
        $this->administrator->update(['is_active' => false]);
    } else {
        $this->administrator->delete();
    }

    $this->actingAs($this->administrator)->get($url)->assertForbidden();
})->with(['deactivated', 'deleted']);

test('export downloads enforce the owners current export permission', function () {
    $export = downloadableOrientationExport($this->administrator);
    $url = orientationExportUrl($export);
    $this->administrator->syncRoles([]);
    $this->administrator->syncPermissions([
        PermissionName::AccessAdminPanel->value,
        PermissionName::ViewAllOrientationSessions->value,
    ]);

    $this->actingAs($this->administrator)->get($url)->assertForbidden();
});

test('export downloads only allow the signed CSV format', function () {
    $export = downloadableOrientationExport($this->administrator);

    $this->get(orientationExportUrl($export, ExportFormat::Xlsx->value))->assertNotFound();
});

test('export downloads reject incomplete exports', function (array $attributes) {
    $export = downloadableOrientationExport($this->administrator);
    $export->update($attributes);

    $this->get(orientationExportUrl($export))->assertNotFound();
})->with([
    'not marked complete' => [['completed_at' => null]],
    'rows still processing' => [['processed_rows' => 0]],
]);

test('export downloads reject missing required files', function (string $missing) {
    $export = downloadableOrientationExport($this->administrator);
    Storage::disk('local')->delete($export->getFileDirectory().'/'.$missing);

    $this->get(orientationExportUrl($export))->assertNotFound();
})->with(['headers.csv', '0000000000000001.csv']);
