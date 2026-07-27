<?php

declare(strict_types=1);

namespace App\Http\Controllers\Company;

use App\Concerns\BuildsLicenseRoomContext;
use App\Concerns\SyncsLicenseBrands;
use App\Enums\Scale;
use App\Http\Requests\Company\StoreLicenseRequest;
use App\Http\Requests\Company\UpdateLicenseRequest;
use App\Models\Company;
use App\Models\License;
use App\Models\Standard;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class LicenseController
{
    use BuildsLicenseRoomContext;
    use SyncsLicenseBrands;

    /**
     * Show the licenses of the given company.
     */
    public function index(Company $company): Response
    {
        Gate::authorize('view', $company);

        return Inertia::render('company/licenses/Index', [
            'company' => $company->only(['id', 'name', 'color', 'created_at', 'updated_at']),
            'companies' => $this->organisationCompanies($company),
            'licenses' => $company->licenses()
                ->with('standard:id,code')
                ->latest('id')
                ->get()
                ->map(fn (License $license): array => [
                    'id' => $license->id,
                    'standard' => $license->standard?->code,
                    'color' => $license->color?->value,
                    'cml_number' => $license->cml_number,
                    'expires_at' => $license->expires_at,
                ]),
        ]);
    }

    /**
     * Show the license "room" landing page.
     */
    public function show(Company $company, License $license): Response
    {
        Gate::authorize('view', $company);
        Gate::authorize('view', $license);

        return Inertia::render('company/licenses/Show', $this->licenseRoomProps($company, $license));
    }

    /**
     * Show the create license page.
     */
    public function create(Company $company): Response
    {
        Gate::authorize('view', $company);
        Gate::authorize('create', License::class);

        return Inertia::render('company/licenses/Create', [
            'company' => $company->only(['id', 'name']),
            ...$this->formOptions(),
        ]);
    }

    /**
     * Store a new license under the given company.
     */
    public function store(StoreLicenseRequest $request, Company $company): RedirectResponse
    {
        Gate::authorize('view', $company);
        Gate::authorize('create', License::class);

        $license = $company->licenses()->create($this->licenseAttributes($request));
        $this->syncBrands($license, $request);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('License created.')]);

        return to_route('company.licenses.index', $company);
    }

    /**
     * Show the edit license page.
     */
    public function edit(Company $company, License $license): Response
    {
        Gate::authorize('view', $company);
        Gate::authorize('update', $license);

        return Inertia::render('company/licenses/Edit', [
            'company' => $company->only(['id', 'name']),
            'license' => [
                'id' => $license->id,
                'standard_id' => $license->standard_id,
                'color' => $license->color?->value,
                'cml_number' => $license->cml_number,
                'invoice_number_pattern' => $license->invoice_number_pattern,
                'granted_at' => $license->granted_at?->format('Y-m-d'),
                'valid_till' => $license->expires_at?->format('Y-m-d'),
                'scale' => $license->scale?->value,
                'brands' => $license->brands()->pluck('name'),
            ],
            ...$this->formOptions(),
        ]);
    }

    /**
     * Update the given license.
     */
    public function update(UpdateLicenseRequest $request, Company $company, License $license): RedirectResponse
    {
        Gate::authorize('view', $company);
        Gate::authorize('update', $license);

        $license->update($this->licenseAttributes($request));
        $this->syncBrands($license, $request);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('License updated.')]);

        return to_route('company.licenses.index', $company);
    }

    /**
     * The dropdown options shared by the license form pages.
     *
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'standards' => Standard::query()->orderBy('code')->get(['id', 'code', 'name']),
            'scales' => collect(Scale::cases())->map(fn (Scale $scale): array => [
                'value' => $scale->value,
                'label' => $scale->label(),
            ]),
        ];
    }

    /**
     * Map the validated license input to model attributes.
     *
     * @return array<string, mixed>
     */
    private function licenseAttributes(FormRequest $request): array
    {
        return [
            'standard_id' => $request->validated('standard_id'),
            'cml_number' => $request->validated('cml_number'),
            'invoice_number_pattern' => $request->validated('invoice_number_pattern') ?: null,
            'granted_at' => $request->validated('granted_at'),
            'expires_at' => $request->validated('valid_till'),
            'scale' => $request->validated('scale'),
            'color' => $request->validated('color'),
        ];
    }
}
