<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictSuspendedAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->suspended_at && ! $request->routeIs('appeals.*', 'logout')) {
            return $request->expectsJson() ? response()->json(['message' => 'Compte suspendu.'], 403) : redirect()->route('appeals.index');
        }

        return $next($request);
    }
}
