<?php

declare(strict_types=1);

namespace App\Http\Controllers\Organisation;

use App\Http\Requests\Admin\UpdateOrganisationRequest;
use App\Models\Organisation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class SettingsController
{
    /**
     * Show the organisation's general settings page.
     */
    public function edit(Request $request): Response
    {
        $organisation = $this->resolveOrganisation($request);

        Gate::authorize('view', $organisation);

        return Inertia::render('organisation/settings/General', [
            'organisation' => $organisation->only(['id', 'name', 'color', 'created_at', 'updated_at']),
        ]);
    }

    /**
     * Update the organisation's details.
     */
    public function update(UpdateOrganisationRequest $request): RedirectResponse
    {
        $organisation = $this->resolveOrganisation($request);

        Gate::authorize('update', $organisation);

        $organisation->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Organisation updated.')]);

        return to_route('organisation.settings.edit');
    }

    /**
     * Get the authenticated organisation admin's organisation.
     */
    private function resolveOrganisation(Request $request): Organisation
    {
        $organisation = $request->user()?->organisation;

        abort_if($organisation === null, 404);

        return $organisation;
    }
}
