<?php

namespace App\Filament\Admin\Resources\OrientationSessions\Exports;

use App\Enums\OrientationSessionStatus;
use App\Models\DeliveryMethod;
use App\Models\Department;
use App\Models\OrientationProgramme;
use App\Models\OrientationSession;
use App\Models\SessionDuration;
use App\Models\User;
use Carbon\CarbonInterface;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Filament\Notifications\Notification;

class OrientationSessionExporter extends Exporter
{
    protected static ?string $model = OrientationSession::class;

    public static function getColumns(): array
    {
        return [
            self::column('programme', 'programme', function (OrientationSession $record, array $options): string {
                $programme = $record->programme;

                return $programme instanceof OrientationProgramme
                    ? $programme->localizedTitle(self::locale($options))
                    : self::notAvailable($options);
            }),
            self::column('department', 'department', function (OrientationSession $record, array $options): string {
                $department = $record->department;

                return $department instanceof Department
                    ? $department->localizedTitle(self::locale($options))
                    : self::notAvailable($options);
            }),
            self::column('presenter', 'presenter', fn (OrientationSession $record, array $options): string => $record->presenterNames(self::locale($options)) ?: self::notAvailable($options)),
            self::column('topics', 'topics', fn (OrientationSession $record, array $options): string => $record->topics ?: self::notAvailable($options)),
            self::column('duration', 'duration', function (OrientationSession $record, array $options): string {
                $duration = $record->sessionDuration;

                if (! $duration instanceof SessionDuration) {
                    return self::notAvailable($options);
                }

                $label = $duration->localizedTitle(self::locale($options));

                return $record->custom_duration ? "{$label} ({$record->custom_duration})" : $label;
            }),
            self::column('delivery_method', 'delivery_method', function (OrientationSession $record, array $options): string {
                $method = $record->deliveryMethod;

                return $method instanceof DeliveryMethod
                    ? $method->localizedTitle(self::locale($options))
                    : self::notAvailable($options);
            }),
            self::column('status', 'status', function (OrientationSession $record, array $options): string {
                $status = $record->getAttribute('status');

                return $status instanceof OrientationSessionStatus
                    ? $status->label(self::locale($options))
                    : self::notAvailable($options);
            }),
            self::column('submitted_by', 'submitted_by', function (OrientationSession $record, array $options): string {
                $submitter = $record->submittedBy;

                return $submitter instanceof User ? $submitter->name : self::notAvailable($options);
            }),
            self::column('submitted_at', 'submitted_at', function (OrientationSession $record, array $options): string {
                $submittedAt = $record->getAttribute('submitted_at');

                return $submittedAt instanceof CarbonInterface
                    ? $submittedAt->copy()->utc()->format('Y-m-d H:i:s').' UTC'
                    : self::notAvailable($options);
            }),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        return __('admin.orientation_sessions.export.completed', [
            'count' => $export->successful_rows,
        ], self::locale($export->getOptions()));
    }

    public static function modifyCompletedNotification(Notification $notification, Export $export): Notification
    {
        $actor = $export->user;

        if ($actor instanceof User) {
            activity('orientation_sessions')
                ->causedBy($actor)
                ->event('orientation_sessions_exported')
                ->withProperties([
                    'export_id' => $export->getKey(),
                    'format' => 'csv',
                    'row_count' => $export->successful_rows,
                    'locale' => self::locale($export->getOptions()),
                    'filters' => $export->getOptions()['filters'] ?? [],
                    'search_applied' => (bool) ($export->getOptions()['search_applied'] ?? false),
                ])
                ->log('Orientation sessions exported');
        }

        return $notification;
    }

    public function getJobConnection(): ?string
    {
        return 'sync';
    }

    public function getFileName(Export $export): string
    {
        return 'orientation-sessions-'.$export->created_at->format('Y-m-d-His').'-'.$export->getKey();
    }

    private static function column(string $name, string $label, callable $state): ExportColumn
    {
        return ExportColumn::make($name)
            ->label(fn (): string => __('admin.orientation_sessions.fields.'.$label))
            ->state($state)
            ->preventFormulaInjection();
    }

    /** @param array<string, mixed> $options */
    private static function locale(array $options): string
    {
        return ($options['locale'] ?? null) === 'ar' ? 'ar' : 'en';
    }

    /** @param array<string, mixed> $options */
    private static function notAvailable(array $options): string
    {
        return __('admin.orientation_sessions.not_available', locale: self::locale($options));
    }
}
