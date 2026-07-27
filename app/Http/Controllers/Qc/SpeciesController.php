<?php

declare(strict_types=1);

namespace App\Http\Controllers\Qc;

use App\Enums\SpeciesType;
use App\Http\Requests\Qc\ReorderSpeciesRequest;
use App\Http\Requests\Qc\SpeciesRequest;
use App\Models\Company;
use App\Models\Species;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class SpeciesController
{
    /**
     * Show one of the company's species lists, ordered by usage: the core
     * veneer and face veneer lists are kept apart and reached by naming a
     * type, which the menu links to separately.
     */
    public function index(Request $request, Company $company): Response
    {
        Gate::authorize('view', $company);

        $type = SpeciesType::tryFrom($request->string('type')->value()) ?? SpeciesType::CoreVeneer;

        return Inertia::render('qc/species/Index', [
            'company' => $company->only(['id', 'name', 'color']),
            'activeType' => $type->value,
            'species' => $this->speciesOfType($company, $type),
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

        return $this->backToList($company, SpeciesType::from($type));
    }

    /**
     * Rename a species.
     */
    public function update(SpeciesRequest $request, Company $company, Species $species): RedirectResponse
    {
        Gate::authorize('view', $company);

        $species->update(['name' => $request->validated('name')]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Species updated.')]);

        return $this->backToList($company, $species->type);
    }

    /**
     * Remove a species from its list.
     */
    public function destroy(Company $company, Species $species): RedirectResponse
    {
        Gate::authorize('view', $company);

        $type = $species->type;

        $species->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Species removed.')]);

        return $this->backToList($company, $type);
    }

    /**
     * Persist the drag-and-drop usage order of a species list.
     */
    public function reorder(ReorderSpeciesRequest $request, Company $company): RedirectResponse
    {
        Gate::authorize('view', $company);

        $ids = $request->orderedIds();

        DB::transaction(function () use ($company, $ids): void {
            foreach ($ids as $position => $id) {
                $company->species()->whereKey($id)->update(['position' => $position + 1]);
            }
        });

        // A list only ever reorders its own type, so the first of the
        // reordered species names the list to return to.
        $type = $company->species()->whereKey($ids[0])->value('type');

        return $this->backToList($company, $type instanceof SpeciesType ? $type : SpeciesType::CoreVeneer);
    }

    /**
     * Back to the list that was worked in, so adding, renaming, removing
     * and reordering all leave the user where they were.
     */
    private function backToList(Company $company, SpeciesType $type): RedirectResponse
    {
        return to_route('qc.companies.species.index', [
            'company' => $company,
            'type' => $type->value,
        ]);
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
