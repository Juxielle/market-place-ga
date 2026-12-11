<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureClientAccount
{
    /**
     * Reserve l'espace personnel aux comptes clients, sans accès back-office.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->can('access-backoffice')) {
            abort(403, 'Cet espace est réservé aux comptes clients.');
        }

        return $next($request);
    }
}
