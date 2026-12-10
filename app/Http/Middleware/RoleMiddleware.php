<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Izinkan hanya pengguna dengan peran (role) yang ditentukan.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            abort(403, 'Akses ditolak.');
        }

        $isTenantOnProspectiveRoute = $user->isTenant()
            && in_array(User::ROLE_PROSPECTIVE, $roles, true);
        $activationNotification = null;

        if ($user->isTenant() && (in_array(User::ROLE_TENANT, $roles, true) || $isTenantOnProspectiveRoute)) {
            $activationNotification = $user->notifications()
                ->where('data->type', 'tenant_activated')
                ->latest()
                ->first();

            if ($activationNotification
                && $request->session()->get('tenant_activation_notice_seen') !== $activationNotification->id) {
                $activationNotification->markAsRead();
                $request->session()->put('tenant_activation_notice_seen', $activationNotification->id);

                if ($isTenantOnProspectiveRoute) {
                    $request->session()->flash('tenant_activation_welcome', true);
                } else {
                    $request->session()->now('tenant_activation_welcome', true);
                }
            }
        }

        if ($roles !== [] && ! in_array($user->role, $roles, true)) {
            if ($isTenantOnProspectiveRoute && $activationNotification) {
                return redirect()->route('tenant.dashboard');
            }

            abort(403, 'Akses ditolak.');
        }

        return $next($request);
    }
}
