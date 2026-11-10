<?php

namespace App\Http\Middleware;

use App\Services\LibrarySettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreventDuringLibraryMaintenance
{
    public function __construct(private LibrarySettings $settings) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('login', 'logout') || $request->user()?->isAdmin()) {
            return $next($request);
        }

        $settings = $this->settings->current();

        if (! $settings->maintenance_enabled) {
            return $next($request);
        }

        $message = $settings->maintenance_message ?: 'Thư viện đang tạm dừng để bảo trì. Vui lòng quay lại sau.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 503, ['Retry-After' => '300']);
        }

        return response()->view('errors.library-maintenance', compact('message'), 503, ['Retry-After' => '300']);
    }
}
