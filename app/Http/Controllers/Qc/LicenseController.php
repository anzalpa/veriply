<?php

declare(strict_types=1);

namespace App\Http\Controllers\Qc;

use Inertia\Inertia;
use Inertia\Response;
use App\Models\License;
use App\Concerns\SyncsLicenseBrands;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\Qc\UpdateLicenseRequest;

final class LicenseController
{
    use SyncsLicenseBrands;

    /**
     * Show the quality controller's unified license workspace.
     *
     * The workspace presents the license and its company as one screen:
     * quality controllers never navigate separate company or license rooms.
     */
    public function show(License $license): Response
    {
        Gate::authorize('view', $license);

        $license->load(['standard:id,code,name', 'company:id,name,color,organisation_id', 'brands:id,license_id,name']);

        return Inertia::render('qc/licenses/Show', [
            'license' => [
                'id' => $license->id,
                'standard' => $license->standard?->code,
                'standard_name' => $license->standard?->name,
                'color' => $license->color?->value,
                'cml_number' => $license->cml_number,
                'granted_at' => $license->granted_at?->format('Y-m-d'),
                'expires_at' => $license->expires_at?->format('Y-m-d'),
                'scale' => $license->scale?->label(),
                'brands' => $license->brands->pluck('name'),
            ],
            'company' => $license->company?->only(['id', 'name', 'color']),
        ]);
    }

    /**
     * Update the quality controller's assigned license.
     */
    public function update(UpdateLicenseRequest $request, License $license): RedirectResponse
    {
        Gate::authorize('update', $license);

        $license->update([
            'standard_id' => $request->validated('standard_id'),
            'bending_class_id' => $request->validated('bending_class_id'),
            'cml_number' => $request->validated('cml_number'),
            'invoice_number_pattern' => $request->validated('invoice_number_pattern') ?: null,
            'granted_at' => $request->validated('granted_at'),
            'expires_at' => $request->validated('valid_till'),
            'scale' => $request->validated('scale'),
            'color' => $request->validated('color'),
        ]);
        $this->syncBrands($license, $request);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('License updated.')]);

        return to_route('settings.general');
    }
}
