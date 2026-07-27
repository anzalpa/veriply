<?php

declare(strict_types=1);

namespace App\Concerns;

use App\Models\Company;
use App\Models\License;
use Illuminate\Database\Eloquent\Collection;

trait BuildsLicenseRoomContext
{
    /**
     * The shared Inertia props that describe a license "room": the company,
     * its sibling companies and licenses (for the header switchers), and the
     * focused license itself.
     *
     * @return array<string, mixed>
     */
    protected function licenseRoomProps(Company $company, License $license): array
    {
        $license->load(['standard:id,code,name', 'brands:id,license_id,name']);

        return [
            'company' => $company->only(['id', 'name', 'color']),
            'companies' => $this->organisationCompanies($company),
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
            'licenses' => $company->licenses()
                ->with('standard:id,code')
                ->latest('id')
                ->get()
                ->map(fn (License $sibling): array => [
                    'id' => $sibling->id,
                    'standard' => $sibling->standard?->code,
                    'color' => $sibling->color?->value,
                    'cml_number' => $sibling->cml_number,
                ]),
        ];
    }

    /**
     * The companies of the same organisation, for the header switcher.
     *
     * @return Collection<int, Company>
     */
    protected function organisationCompanies(Company $company): Collection
    {
        return Company::query()
            ->where('organisation_id', $company->organisation_id)
            ->orderBy('name')
            ->get(['id', 'name', 'color']);
    }
}
