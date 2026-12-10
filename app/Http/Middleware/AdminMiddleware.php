<?php

namespace App\Http\Middleware;

use App\Services\AI\Support\AiSchemaManager;
use Closure;
use Illuminate\Http\Request;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (!$user) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated.',
                ], 401);
            }

            return redirect()->route('admin.login');
        }

        if (!$user->isAdmin()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Forbidden. Administrator privileges are required.',
                ], 403);
            }

            abort(403, 'Bạn không có quyền truy cập khu vực quản trị.');
        }

        // Automatically ensure AI Blog Studio database tables & columns exist on web admin requests
        if (!$request->is('api/*') && !AiSchemaManager::isReady()) {
            AiSchemaManager::ensureMigrated();
        }

        return $next($request);
    }
}
