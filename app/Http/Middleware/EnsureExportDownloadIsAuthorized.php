<?php

namespace App\Http\Middleware;

use App\Models\OrientationSession;
use App\Models\User;
use Closure;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class EnsureExportDownloadIsAuthorized
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->routeIs('filament.exports.download')) {
            return $next($request);
        }

        abort_unless($request->hasValidSignature(absolute: false), 403);
        abort_unless($request->query('authGuard') === 'web', 403);

        $user = Auth::guard('web')->user();

        abort_unless($user instanceof User, 401);
        abort_unless($user->is_active && ! $user->trashed(), 403);

        $export = $request->route('export');

        abort_unless($export instanceof Export, 404);
        abort_unless((int) $export->user_id === (int) $user->getKey(), 403);
        abort_unless(Gate::forUser($user)->allows('export', OrientationSession::class), 403);
        abort_unless($request->query('format') === 'csv', 404);
        abort_unless(
            $export->completed_at !== null && $export->processed_rows >= $export->total_rows,
            404,
        );

        $disk = $export->getFileDisk();
        $directory = $export->getFileDirectory();

        abort_unless(
            $disk->directoryExists($directory)
                && $disk->fileExists($directory.DIRECTORY_SEPARATOR.'headers.csv'),
            404,
        );

        if ($export->successful_rows > 0) {
            $hasRows = collect($disk->files($directory))->contains(
                fn (string $file): bool => ! str_ends_with($file, 'headers.csv') && str_ends_with($file, '.csv'),
            );

            abort_unless($hasRows, 404);
        }

        return $next($request);
    }
}
