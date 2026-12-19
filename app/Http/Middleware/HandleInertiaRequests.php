<?php

namespace App\Http\Middleware;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\CashCard;
use App\Models\Procurement;
use App\Support\Impersonation;
use App\Support\MaintenanceMode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user === null ? null : [
                    ...$user->toArray(),
                    'role_label' => $user->role->label(),
                ],
                'permissions' => [
                    'manageMasterData' => $user !== null && Gate::forUser($user)->allows('manage-master-data'),
                    'manageUsers' => $user !== null && Gate::forUser($user)->allows('manage-users'),
                    'viewAllProcurements' => $user !== null && Gate::forUser($user)->allows('view-all-procurements'),
                    'createProcurement' => $user !== null && Gate::forUser($user)->allows('create', Procurement::class),
                    // May only propose work: the create screen is the proposal form.
                    'proposeOnly' => $user !== null
                        && ! $user->hasPermission(Permission::CreateProcurement)
                        && $user->mayProposeWork(),
                    'assignPic' => $user !== null && Gate::forUser($user)->allows('assign-pic'),
                    'manageVendorAssessments' => $user !== null && Gate::forUser($user)->allows('manage-vendor-assessments'),
                    'requestCoa' => $user !== null && $user->hasPermission(Permission::RequestCoa),
                    'manageCoaRequests' => $user !== null && $user->hasPermission(Permission::ManageCoaRequests),
                    // The Cash Card menu, and whether it is the only one.
                    'cashCards' => $user !== null && Gate::forUser($user)->allows('viewAny', CashCard::class),
                    'cashCardOnly' => $user !== null && $user->role->isCashCardOnly(),
                    'ulMonitorOnly' => $user !== null && $user->role->isUlMonitorOnly(),
                    'ulMonitoring' => $user !== null && ($user->role === UserRole::ManagerUl || $user->role->isUlMonitorOnly()),
                    // Which menus to show, keyed by the right's name.
                    'menus' => collect(Permission::cases())
                        ->filter(fn (Permission $permission): bool => str_starts_with($permission->value, 'menu.'))
                        ->mapWithKeys(fn (Permission $permission): array => [
                            substr($permission->value, 5) => $user !== null && $user->hasPermission($permission),
                        ])
                        // Whoever decides amendments or DOs gets the Approval menu too.
                        ->put('approvals', $user !== null && Gate::forUser($user)->allows('open-approvals'))
                        // Whoever may request or activate COA gets the Request COA menu too.
                        ->put('coa-requests', $user !== null && Gate::forUser($user)->allows('open-coa-requests'))
                        ->all(),
                ],
            ],
            // The administrator's "Pindah Akun" in the header: whether it may
            // be offered, and who is behind a switched session.
            'impersonation' => [
                'canStart' => Impersonation::canStart($user, $request),
                'active' => $user === null ? null : Impersonation::shared($request),
            ],
            // While the application is closed for maintenance, the signed-in
            // administrator is reminded of it on every page.
            'maintenance' => $user !== null && MaintenanceMode::isActive() ? ['active' => true] : null,
            'unreadNotifications' => $user === null ? 0 : $user->unreadNotifications()->count(),
            // Pinned open only by choice; otherwise it waits behind "Portal Saya".
            'sidebarOpen' => $request->cookie('sidebar_docked') === 'true',
        ];
    }
}
