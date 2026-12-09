<?php

namespace App\Http\Controllers;

use App\Services\AI\Support\AiSchemaManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;

/**
 * Operational maintenance and web-cron endpoints protected by token/auth checks.
 */
class OpsController extends Controller
{
    /**
     * Check whether the request supplies the configured cron/ops secret token.
     */
    private function hasValidCronToken(Request $request, ?string $configuredSecret = null): bool
    {
        $configuredSecret ??= (string) config('services.cron.secret', '');
        if ($configuredSecret === '') {
            return false;
        }

        $providedToken = (string) ($request->header('X-Cron-Token') ?: $request->query('token', ''));

        return $providedToken !== '' && hash_equals($configuredSecret, $providedToken);
    }

    /**
     * Guard one-time setup/migration endpoints against anonymous access outside local/testing.
     */
    private function authorizeSetupEndpoint(Request $request): void
    {
        if (app()->environment(['local', 'testing'])) {
            return;
        }

        if (Auth::check() || $this->hasValidCronToken($request)) {
            return;
        }

        abort(403, 'Unauthorized setup endpoint access.');
    }

    /**
     * Run due scheduled blog publishing and AI automations for external cron pings.
     */
    public function cronScheduleRun(Request $request)
    {
        $configuredSecret = (string) config('services.cron.secret', '');
        if ($configuredSecret !== '' && !Auth::check() && !$this->hasValidCronToken($request, $configuredSecret)) {
            abort(403, 'Invalid cron token.');
        if (!Auth::check()) {
            if ($configuredSecret === '' && !app()->environment(['local', 'testing'])) {
                abort(403, 'Cron secret is not configured.');
            }
            if ($configuredSecret !== '' && !$this->hasValidCronToken($request, $configuredSecret)) {
                abort(403, 'Invalid cron token.');
            }
        }

        @set_time_limit(300);
        @ignore_user_abort(true);

        try {
            if (!AiSchemaManager::isReady()) {
                AiSchemaManager::ensureMigrated();
            }

            Artisan::call('blog:publish-scheduled');
            $publishOutput = trim(Artisan::output());

            Artisan::call('blog:run-automations');
            $automationOutput = trim(Artisan::output());

            return response()->json([
                'status' => 'ok',
                'timestamp_utc' => now()->toIso8601String(),
                'timestamp_vn' => now('Asia/Ho_Chi_Minh')->format('Y-m-d H:i:s'),
                'publish_scheduled' => $publishOutput,
                'run_automations' => $automationOutput,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
            return $this->opsJsonError($e, 'Cron schedule run failed', 'Scheduled task execution failed.');
        }
    }

    /**
     * Log operational failures internally without leaking exception details in production.
     */
    private function opsJsonError(\Throwable $e, string $logContext, string $publicMessage)
    {
        \Illuminate\Support\Facades\Log::error($logContext, ['exception' => $e]);

        return response()->json([
            'status' => 'error',
            'message' => app()->environment(['local', 'testing'])
                ? $e->getMessage()
                : $publicMessage,
        ], 500);
    }

    /**
     * Run idempotent migrations and clear framework caches.
     */
    public function setupMigrate(Request $request)
    {
        $this->authorizeSetupEndpoint($request);

        try {
            Artisan::call('migrate', ['--force' => true]);
            AiSchemaManager::flushCache();
            Artisan::call('config:clear');
            Artisan::call('route:clear');
            Artisan::call('view:clear');
            Artisan::call('cache:clear');

            return response()->json([
                'status' => 'ok',
                'message' => 'Database migrated and caches cleared successfully!',
                'ai_schema_ready' => AiSchemaManager::isReady(),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
            return $this->opsJsonError($e, 'Setup migration failed', 'Migration failed.');
        }
    }

    /**
     * Run initial migrations, seeds, and storage link for fresh hosting setup.
     */
    public function setupDb(Request $request)
    {
        $this->authorizeSetupEndpoint($request);

        try {
            Artisan::call('migrate', ['--force' => true]);
            Artisan::call('db:seed', ['--force' => true]);
            Artisan::call('storage:link');

            return 'Database migrated, seeded, and storage linked successfully!';
        } catch (\Throwable $e) {
            return response('Error: ' . $e->getMessage(), 500);
            \Illuminate\Support\Facades\Log::error('Setup database failed', ['exception' => $e]);

            return response(
                app()->environment(['local', 'testing']) ? 'Error: ' . $e->getMessage() : 'Setup database failed.',
                500
            );
        }
    }

    /**
     * Create public/storage symlink if missing.
     */
    public function setupStorage(Request $request)
    {
        $this->authorizeSetupEndpoint($request);

        try {
            Artisan::call('storage:link');

            return 'Storage symlink created successfully!';
        } catch (\Throwable $e) {
            return response('Error: ' . $e->getMessage(), 500);
            \Illuminate\Support\Facades\Log::error('Setup storage failed', ['exception' => $e]);

            return response(
                app()->environment(['local', 'testing']) ? 'Error: ' . $e->getMessage() : 'Setup storage failed.',
                500
            );
        }
    }

    /**
     * Switch session UI locale (`en` | `vi`).
     */
    public function switchLocale(string $locale)
    {
        if (in_array($locale, ['en', 'vi'], true)) {
            session()->put('locale', $locale);
        }

        return redirect()->back();
    }

    /**
     * Fallback handler serving files under public storage when hosting lacks symlinks.
     */
    public function serveStorage(string $path)
    {
        if (str_contains($path, '..')) {
        $normalized = str_replace('\\', '/', ltrim($path, '/\\'));
        if ($normalized === '' || str_contains($normalized, "\0") || str_contains($normalized, '..')) {
            abort(404);
        }

        $filePath = storage_path('app/public/' . ltrim($path, '/'));
        if (!file_exists($filePath) || !is_file($filePath)) {
        // Block dotfiles/hidden directories and executable extensions inside storage
        foreach (explode('/', $normalized) as $segment) {
            if ($segment === '' || str_starts_with($segment, '.')) {
                abort(404);
            }
        }

        $extension = strtolower(pathinfo($normalized, PATHINFO_EXTENSION));
        if (in_array($extension, ['php', 'phtml', 'php3', 'php4', 'php5', 'phar', 'cgi', 'pl', 'py', 'sh', 'htaccess'], true)) {
            abort(404);
        }

        $headers = [];
        if (str_ends_with(strtolower($filePath), '.svg')) {
        $baseDir = realpath(storage_path('app/public'));
        $resolvedFile = realpath(storage_path('app/public/' . $normalized));
        if ($baseDir === false || $resolvedFile === false || !is_file($resolvedFile)) {
            abort(404);
        }

        $basePrefix = rtrim($baseDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (!str_starts_with($resolvedFile, $basePrefix)) {
            abort(404);
        }

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
        ];
        if ($extension === 'svg') {
            $headers['Content-Type'] = 'image/svg+xml';
            $headers['Content-Security-Policy'] = 'sandbox';
        }

        return response()->file($filePath, $headers);
        if (is_readable($resolvedFile)) {
            return response()->file($resolvedFile, $headers);
        }

        // Fallback for Windows NTFS ACL sandboxes where is_readable() returns false despite readable handle
        $stream = @fopen($resolvedFile, 'rb');
        if ($stream === false) {
            abort(404);
        }

        if (!isset($headers['Content-Type'])) {
            $detectedMime = @mime_content_type($resolvedFile);
            $headers['Content-Type'] = is_string($detectedMime) && $detectedMime !== '' ? $detectedMime : 'application/octet-stream';
        }
        $size = @filesize($resolvedFile);
        if (is_int($size) && $size >= 0) {
            $headers['Content-Length'] = (string) $size;
        }

        return response()->stream(function () use ($stream): void {
            fpassthru($stream);
            fclose($stream);
        }, 200, $headers);
    }
}
