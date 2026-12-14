<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Keeps editors out of screens that hold customer data, settings or other admins. */
class AdminRole
{
    public function handle(Request $request, Closure $next, string $role = 'admin'): Response
    {
        abort_unless($request->user('admin')?->role === $role, 403, 'Your role does not include this screen.');

        return $next($request);
    }
}
