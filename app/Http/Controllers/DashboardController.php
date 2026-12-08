<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;

class DashboardController extends Controller
{
    /** `/dashboard` dispatch per peran ke dashboard nyata (H.1–H.3); `auth`; `role` tetap. */
    public function index(): RedirectResponse
    {
        $user = auth()->user();

        $route = match (true) {
            $user->isAdmin() => 'admin.dashboard',
            $user->isTenant() => 'tenant.dashboard',
            default => 'prospective.dashboard',
        };

        return redirect()->route($route);
    }
}
