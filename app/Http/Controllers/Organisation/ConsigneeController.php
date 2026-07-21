<?php

declare(strict_types=1);

namespace App\Http\Controllers\Organisation;

use App\Concerns\ManagesConsignees;
use App\Http\Requests\ConsigneeRequest;
use App\Models\Consignee;
use App\Models\Organisation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ConsigneeController
{
    use ManagesConsignees;

    /**
     * Show the consignees of the admin's organisation.
     */
    public function index(Request $request): Response
    {
        $organisation = $this->resolveOrganisation($request);

        return Inertia::render('organisation/consignees/Index', [
            'consignees' => $organisation->consignees()
                ->with(['state:id,name', 'district:id,name'])
                ->orderBy('name')
                ->get()
                ->map(fn (Consignee $consignee): array => $this->consigneeRow(
                    $consignee,
                    'Organisation',
                    route('organisation.consignees.edit', $consignee),
                    route('organisation.consignees.destroy', $consignee),
                )),
        ]);
    }

    /**
     * Show the create consignee page.
     */
    public function create(Request $request): Response
    {
        $this->resolveOrganisation($request);

        return Inertia::render('organisation/consignees/Create', $this->locationOptions());
    }

    /**
     * Store a new consignee for the organisation.
     */
    public function store(ConsigneeRequest $request): RedirectResponse
    {
        $organisation = $this->resolveOrganisation($request);

        $organisation->consignees()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Consignee created.')]);

        return to_route('organisation.consignees.index');
    }

    /**
     * Show the edit consignee page.
     */
    public function edit(Request $request, Consignee $consignee): Response
    {
        $organisation = $this->resolveOrganisation($request);
        $this->authorizeConsignee($organisation, $consignee);

        return Inertia::render('organisation/consignees/Edit', [
            'consignee' => $this->consigneeFormData($consignee),
            ...$this->locationOptions(),
        ]);
    }

    /**
     * Update the given organisation consignee.
     */
    public function update(ConsigneeRequest $request, Consignee $consignee): RedirectResponse
    {
        $organisation = $this->resolveOrganisation($request);
        $this->authorizeConsignee($organisation, $consignee);

        $consignee->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Consignee updated.')]);

        return to_route('organisation.consignees.index');
    }

    /**
     * Delete the given organisation consignee.
     */
    public function destroy(Request $request, Consignee $consignee): RedirectResponse
    {
        $organisation = $this->resolveOrganisation($request);
        $this->authorizeConsignee($organisation, $consignee);

        $consignee->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Consignee deleted.')]);

        return to_route('organisation.consignees.index');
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

    /**
     * Ensure the consignee belongs to the organisation.
     */
    private function authorizeConsignee(Organisation $organisation, Consignee $consignee): void
    {
        abort_unless(
            $consignee->owner_type === $organisation->getMorphClass()
                && $consignee->owner_id === $organisation->id,
            404,
        );
    }
}
