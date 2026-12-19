<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps UL monitoring accounts strictly inside the read-only UL monitoring
 * pages: dashboard redirects to /pantau-ul, and every procurement edit, file
 * download, document preview, cash card, or administration route returns 403.
 */
class ConfineUlMonitorRoles
{
    /**
     * The routes open to PemantauUl accounts.
     *
     * @var array<int, string>
     */
    private const OPEN = [
        'ul-monitoring.*',
        'notifications.*',
        'profile.*',
        'security.*',
        'user-password.*',
        'two-factor.*',
        'passkey.*',
        'password.*',
        'verification.*',
        'appearance.*',
        'login',
        'login.*',
        'logout',
        'home',
        'well-known.*',
        'impersonation.destroy',
    ];

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $name = $request->route()?->getName();

        if ($user === null || ! $user->role->isUlMonitorOnly() || $name === null) {
            return $next($request);
        }

        if ($name === 'dashboard') {
            return redirect()->route('ul-monitoring.index');
        }

        abort_unless(Str::is(self::OPEN, $name), 403);

        return $next($request);
    }
}
