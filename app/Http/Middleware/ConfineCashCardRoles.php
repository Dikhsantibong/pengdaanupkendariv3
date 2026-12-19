<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the Manager UL and the pengusul UL to the Cash Card menu: their
 * dashboard is the cash card page, and every other page of the application
 * stays closed to them. Their own account settings, notifications and
 * signing in and out stay open.
 */
class ConfineCashCardRoles
{
    /**
     * The routes open to them.
     *
     * @var array<int, string>
     */
    private const OPEN = [
        'cash-cards.*',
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

        if ($user === null || ! $user->role->isCashCardOnly() || $name === null) {
            return $next($request);
        }

        if ($name === 'dashboard') {
            return redirect()->route('cash-cards.index');
        }

        if ($user->role === UserRole::ManagerUl && Str::is('ul-monitoring.*', $name)) {
            return $next($request);
        }

        abort_unless(Str::is(self::OPEN, $name), 403);

        return $next($request);
    }
}
