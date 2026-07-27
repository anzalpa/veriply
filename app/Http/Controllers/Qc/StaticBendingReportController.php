<?php

declare(strict_types=1);

namespace App\Http\Controllers\Qc;

use Inertia\Inertia;
use Inertia\Response;
use App\Models\License;
use App\Models\StaticBendingReport;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use App\Http\Requests\Qc\StoreStaticBendingReportRequest;

final class StaticBendingReportController
{
    /**
     * Show the static bending strength reports of the license.
     */
    public function index(License $license): Response
    {
        Gate::authorize('view', $license);

        $license->load('standard:id,code');

        return Inertia::render('qc/static-bending-reports/Index', [
            'license' => [
                'id' => $license->id,
                'standard' => $license->standard?->code,
                'color' => $license->color?->value,
            ],
            'reports' => $license->staticBendingReports()
                ->with('bendingClass:id,name')
                ->latest('id')
                ->get()
                ->map(fn (StaticBendingReport $report): array => [
                    'id' => $report->id,
                    'bending_class' => $report->bendingClass?->name,
                    'moe_along_average' => $report->moe_along_average,
                    'moe_along_minimum' => $report->moe_along_minimum,
                    'moe_across_average' => $report->moe_across_average,
                    'moe_across_minimum' => $report->moe_across_minimum,
                    'mor_along_average' => $report->mor_along_average,
                    'mor_along_minimum' => $report->mor_along_minimum,
                    'mor_across_average' => $report->mor_across_average,
                    'mor_across_minimum' => $report->mor_across_minimum,
                    'created_at' => $report->created_at,
                ]),
        ]);
    }

    /**
     * Show the create static bending strength report page.
     *
     * The pass values shown under each field come from the license's own
     * bending class, which the quality controller sets in the settings.
     */
    public function create(License $license): Response
    {
        Gate::authorize('view', $license);

        $license->load(['standard:id,code', 'bendingClass']);

        return Inertia::render('qc/static-bending-reports/Create', [
            'license' => [
                'id' => $license->id,
                'standard' => $license->standard?->code,
                'color' => $license->color?->value,
            ],
            'bendingClass' => $license->bendingClass?->only([
                'name',
                'moe_min_average',
                'moe_min_individual',
                'mor_min_average',
                'mor_min_individual',
            ]),
        ]);
    }

    /**
     * Store a new static bending strength report for the license.
     */
    public function store(StoreStaticBendingReportRequest $request, License $license): RedirectResponse
    {
        Gate::authorize('view', $license);

        if ($license->bending_class_id === null) {
            throw ValidationException::withMessages([
                'bending_class' => __('Set the bending class of this license in the settings first.'),
            ]);
        }

        $license->staticBendingReports()->create([
            ...$request->validated(),
            'bending_class_id' => $license->bending_class_id,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Static bending report created.')]);

        return to_route('qc.licenses.static-bending-reports.index', $license);
    }
}
