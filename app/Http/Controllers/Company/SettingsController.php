<?php

declare(strict_types=1);

namespace App\Http\Controllers\Company;

use Inertia\Inertia;
use Inertia\Response;
use App\Models\Company;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\Company\UpdateSettingsRequest;

final class SettingsController
{
    /**
     * Show the company's general settings page.
     */
    public function edit(Company $company): Response
    {
        Gate::authorize('view', $company);

        return Inertia::render('company/settings/General', [
            'company' => $company->only(['id', 'name', 'color', 'working_days', 'created_at', 'updated_at']),
            'companies' => Company::query()
                ->where('organisation_id', $company->organisation_id)
                ->orderBy('name')
                ->get(['id', 'name', 'color']),
        ]);
    }

    /**
     * Update the company's details.
     */
    public function update(UpdateSettingsRequest $request, Company $company): RedirectResponse
    {
        Gate::authorize('update', $company);

        $company->update($request->payload());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Company updated.')]);

        return to_route('company.settings.edit', $company);
    }
}
