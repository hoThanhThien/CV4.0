<?php

namespace App\Http\Controllers;

use App\Services\AI\Support\AiSchemaManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/**
 * Operational maintenance and web-cron endpoints protected by strict header token & Admin RBAC checks.
 */
class OpsController extends Controller
{
    /**
     * Check whether the request supplies the configured cron secret strictly via HTTP header.
     * Query-string tokens (`?token=...`) are intentionally rejected to prevent URL/log leakage.
     */
    private function hasValidCronToken(Request $request, ?string $configuredSecret = null): bool
    {
        $configuredSecret ??= (string) config('services.cron.secret', '');
        if ($configuredSecret === '') {
            return false;
        }

        $providedToken = trim((string) $request->header('X-Cron-Token', ''));

        return $providedToken !== '' && hash_equals($configuredSecret, $providedToken);
    }

    /**
     * Determine whether the current authenticated session belongs to an administrator.
     */
    private function isAuthenticatedAdmin(Request $request): bool
    {
        $user = $request->user();

        return $user !== null && method_exists($user, 'isAdmin') && $user->isAdmin();
    }

    /**
     * Guard internal maintenance endpoints:
     * - Rejects non-POST requests (prevents CSRF/GET state mutations).
     * - Requires authenticated Admin role.
     * - Disabled in production unless explicitly opted-in via OPS_ALLOW_WEB_SETUP=true.
     */
    private function authorizeSetupEndpoint(Request $request): void
    {
        if (!$request->isMethod('post')) {
            abort(405, 'Method not allowed.');
        }

        if (!$this->isAuthenticatedAdmin($request)) {
            abort(403, 'Administrator privileges are required.');
        }

        if (!app()->environment(['local', 'testing']) && !config('services.ops.allow_web_setup', false)) {
            abort(404, 'Web setup endpoints are disabled in production. Use CLI deployment commands.');
        }
    }

    /**
     * Run due scheduled blog publishing and AI automations for external cron pings.
     */
    public function cronScheduleRun(Request $request)
    {
        $configuredSecret = (string) config('services.cron.secret', '');

        if (!$this->isAuthenticatedAdmin($request)) {
            // Explicitly reject query-string tokens even if empty/fallback paths exist
            if ($request->query->has('token') && !$this->hasValidCronToken($request, $configuredSecret)) {
                abort(403, 'Query string tokens are not accepted. Use the X-Cron-Token header.');
            }

            if ($configuredSecret === '' && !app()->environment(['local', 'testing'])) {
                abort(403, 'Cron secret is not configured.');
            }

            if ($configuredSecret !== '' && !$this->hasValidCronToken($request, $configuredSecret)) {
                abort(403, 'Invalid or missing X-Cron-Token header.');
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
            return $this->opsJsonError($e, 'Cron schedule run failed', 'Scheduled task execution failed.');
        }
    }

    /**
     * Log operational failures internally without exposing credentials, stack traces, or internal details.
     */
    private function opsJsonError(\Throwable $e, string $logContext, string $publicMessage)
    {
        Log::error($logContext, [
            'exception_class' => get_class($e),
            'code' => $e->getCode(),
            'message' => $this->redactSensitiveText($e->getMessage()),
        ]);

        $showDebugDetail = app()->environment(['local', 'testing']) && (bool) config('app.debug', false);

        return response()->json([
            'status' => 'error',
            'message' => $showDebugDetail
                ? $this->redactSensitiveText($e->getMessage())
                : $publicMessage,
        ], 500);
    }

    /**
     * Redact potential credentials, DSN passwords, and bearer/API tokens before logging.
     */
    private function redactSensitiveText(string $text): string
    {
        $patterns = [
            '/(password|passwd|pwd|secret|token|api[_-]?key|authorization)\s*[:=]\s*[^\s,;]+/i' => '$1=[REDACTED]',
            '/([a-z][a-z0-9+\-.]*:\/\/[^:\s\/]+:)([^@\s\/]+)(@)/i' => '$1[REDACTED]$3',
            '/\b(AIza[0-9A-Za-z\-_]{20,}|sk-[0-9A-Za-z\-_]{16,}|ghp_[0-9A-Za-z]{20,})\b/' => '[REDACTED_KEY]',
        ];

        return (string) preg_replace(array_keys($patterns), array_values($patterns), $text);
    }

    /**
     * Run idempotent migrations and clear framework caches (Admin POST only, opt-in outside local/testing).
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
            return $this->opsJsonError($e, 'Setup migration failed', 'Migration failed.');
        }
    }

    /**
     * Database seeding over HTTP is permanently disabled to prevent destructive operations.
     */
    public function setupDb(Request $request)
    {
        abort(404, 'Web database setup is disabled. Run php artisan migrate and db:seed via CLI.');
    }

    /**
     * Create public/storage symlink if missing (Admin POST only, opt-in outside local/testing).
     */
    public function setupStorage(Request $request)
    {
        $this->authorizeSetupEndpoint($request);

        try {
            Artisan::call('storage:link');

            return response()->json([
                'status' => 'ok',
                'message' => 'Storage symlink created successfully!',
            ]);
        } catch (\Throwable $e) {
            return $this->opsJsonError($e, 'Setup storage failed', 'Storage setup failed.');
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
        $normalized = str_replace('\\', '/', ltrim($path, '/\\'));
        if ($normalized === '' || str_contains($normalized, "\0") || str_contains($normalized, '..')) {
            abort(404);
        }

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
