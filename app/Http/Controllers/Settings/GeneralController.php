<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Enums\Scale;
use Inertia\Inertia;
use Inertia\Response;
use App\Models\License;
use App\Models\Standard;
use App\Models\BendingClass;
use Illuminate\Http\Request;

final class GeneralController
{
    /**
     * Show the general settings page with the user's license form.
     *
     * Quality controllers maintain their assigned license here, including
     * the bending class that drives the report pass values.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user() ?? abort(401);

        $license = $user->assignedLicenses()->with('brands:id,license_id,name')->latest('id')->first();

        return Inertia::render('settings/General', [
            'license' => $license === null ? null : [
                'id' => $license->id,
                'standard_id' => $license->standard_id,
                'bending_class_id' => $license->bending_class_id,
                'color' => $license->color?->value,
                'cml_number' => $license->cml_number,
                'invoice_number_pattern' => $license->invoice_number_pattern,
                'granted_at' => $license->granted_at?->format('Y-m-d'),
                'valid_till' => $license->expires_at?->format('Y-m-d'),
                'scale' => $license->scale?->value,
                'brands' => $license->brands->pluck('name'),
            ],
            'standards' => Standard::query()->orderBy('code')->get(['id', 'code', 'name']),
            'bendingClasses' => BendingClass::query()->orderBy('moe_min_average')->get(['id', 'name']),
            'scales' => collect(Scale::cases())->map(fn (Scale $scale): array => [
                'value' => $scale->value,
                'label' => $scale->label(),
            ]),
        ]);
    }
}
