<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    /**
     * Ensure only an authenticated Admin identity can access admin APIs.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!($request->user() instanceof Admin)) {
            return response()->json([
                'message' => 'Forbidden: You do not have permission',
            ], 403);
        }

        return $next($request);
    }
}
