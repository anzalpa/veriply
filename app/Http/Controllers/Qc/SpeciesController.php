<?php

declare(strict_types=1);

namespace App\Http\Controllers\Qc;

use App\Enums\SpeciesType;
use App\Http\Requests\Qc\ReorderSpeciesRequest;
use App\Http\Requests\Qc\SpeciesRequest;
use App\Models\Company;
use App\Models\Species;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class SpeciesController
{
    /**
     * Show the company's species, split into core veneer and face veneer
     * lists, each ordered by usage.
     */
    public function index(Company $company): Response
    {
        Gate::authorize('view', $company);

        return Inertia::render('qc/species/Index', [
            'company' => $company->only(['id', 'name']),
            'coreVeneerSpecies' => $this->speciesOfType($company, SpeciesType::CoreVeneer),
            'faceVeneerSpecies' => $this->speciesOfType($company, SpeciesType::FaceVeneer),
        ]);
    }

    /**
     * Add a species to the bottom of its type's list.
     */
    public function store(SpeciesRequest $request, Company $company): RedirectResponse
    {
        Gate::authorize('view', $company);

        $type = $request->validated('type');
        $maxPosition = $company->species()->where('type', $type)->max('position');

        $company->species()->create([
            'name' => $request->validated('name'),
            'type' => $type,
            'position' => (is_int($maxPosition) ? $maxPosition : 0) + 1,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Species added.')]);

        return to_route('qc.companies.species.index', $company);
    }

    /**
     * Rename a species.
     */
    public function update(SpeciesRequest $request, Company $company, Species $species): RedirectResponse
    {
        Gate::authorize('view', $company);

        $species->update(['name' => $request->validated('name')]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Species updated.')]);

        return to_route('qc.companies.species.index', $company);
    }

    /**
     * Remove a species from its list.
     */
    public function destroy(Company $company, Species $species): RedirectResponse
    {
        Gate::authorize('view', $company);

        $species->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Species removed.')]);

        return to_route('qc.companies.species.index', $company);
    }

    /**
     * Persist the drag-and-drop usage order of a species list.
     */
    public function reorder(ReorderSpeciesRequest $request, Company $company): RedirectResponse
    {
        Gate::authorize('view', $company);

        DB::transaction(function () use ($company, $request): void {
            foreach ($request->orderedIds() as $position => $id) {
                $company->species()->whereKey($id)->update(['position' => $position + 1]);
            }
        });

        return to_route('qc.companies.species.index', $company);
    }

    /**
     * The company's species of the given type as id/name rows in order.
     *
     * @return list<array{id: int, name: string}>
     */
    private function speciesOfType(Company $company, SpeciesType $type): array
    {
        return array_values(
            $company->species()->where('type', $type)->get(['id', 'name'])
                ->map(fn (Species $species): array => [
                    'id' => $species->id,
                    'name' => $species->name,
                ])
                ->all(),
        );
    }
}
