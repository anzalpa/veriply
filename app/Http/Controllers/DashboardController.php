<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Role;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;

final class DashboardController
{
    /**
     * Show the dashboard for the authenticated user's role.
     */
    public function index(Request $request): Response|RedirectResponse
    {
        $user = $request->user() ?? abort(401);
        $organisation = $user->organisation;

        // Organisation admins manage their companies as their home screen.
        if ($user->hasRole(Role::OrganisationAdmin->value) && $organisation !== null) {
            return to_route('organisation.companies.index');
        }

        // Quality controllers land straight in their license workspace.
        if ($user->hasRole(Role::QualityController->value)) {
            $licenseId = $user->assignedLicenses()->latest('id')->value('id');

            if ($licenseId !== null) {
                return to_route('qc.licenses.show', $licenseId);
            }

            return Inertia::render('dashboard/QualityController');
        }

        return Inertia::render('Dashboard');
    }
}
