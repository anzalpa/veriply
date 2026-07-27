<?php

declare(strict_types=1);

namespace App\Concerns;

use App\Models\Company;
use App\Models\Consignee;
use App\Models\Country;
use App\Models\District;
use App\Models\State;
use Illuminate\Database\Eloquent\Collection;
use Inertia\Inertia;

trait ManagesConsignees
{
    /**
     * The consignees a company may pick from: its own and its
     * organisation's, as id/name rows sorted by name.
     *
     * @return list<array{id: int, name: string}>
     */
    protected function consigneeOptions(Company $company): array
    {
        $organisation = $company->organisation()->firstOrFail();

        return array_values(
            $company->consignees()->get(['id', 'name'])
                ->concat($organisation->consignees()->get(['id', 'name']))
                ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
                ->map(fn (Consignee $consignee): array => [
                    'id' => $consignee->id,
                    'name' => $consignee->name,
                ])
                ->all(),
        );
    }

    /**
     * Map a consignee to a table row, including the per-row action URLs
     * (null when the viewer cannot edit or delete it in this context).
     *
     * @return array<string, mixed>
     */
    protected function consigneeRow(Consignee $consignee, string $scope, ?string $editUrl, ?string $deleteUrl): array
    {
        return [
            'id' => $consignee->id,
            'name' => $consignee->name,
            'scope' => $scope,
            'city' => $consignee->city,
            'district' => $consignee->district?->name,
            'state' => $consignee->state?->name,
            'pincode' => $consignee->pincode,
            'mobile' => $consignee->mobile,
            'edit_url' => $editUrl,
            'delete_url' => $deleteUrl,
        ];
    }

    /**
     * Delete the consignee, unless invoices still refer to it.
     *
     * The invoices table restricts deletion, so removing a consignee that
     * has been billed would fail at the database. Report that as a toast
     * the user can act on instead of letting the query error surface.
     */
    protected function deleteConsignee(Consignee $consignee): void
    {
        if ($consignee->invoices()->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('This consignee is used on one or more invoices and cannot be deleted.'),
            ]);

            return;
        }

        $consignee->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Consignee deleted.')]);
    }

    /**
     * The consignee fields used to prefill the edit form.
     *
     * @return array<string, mixed>
     */
    protected function consigneeFormData(Consignee $consignee): array
    {
        return $consignee->only([
            'id', 'name', 'address', 'country_id', 'state_id', 'district_id',
            'city', 'pincode', 'telephone', 'mobile', 'email',
        ]);
    }

    /**
     * The geographic options that drive the cascading address dropdowns.
     *
     * The full India dataset is small enough to ship to the client, which
     * filters states by country and districts by state without extra
     * requests. When the data grows to many countries this should become an
     * on-demand lookup keyed by the selected country/state.
     *
     * @return array{
     *     countries: Collection<int, Country>,
     *     states: Collection<int, State>,
     *     districts: Collection<int, District>,
     * }
     */
    protected function locationOptions(): array
    {
        return [
            'countries' => Country::query()->orderBy('name')->get(['id', 'name']),
            'states' => State::query()->orderBy('name')->get(['id', 'country_id', 'name']),
            'districts' => District::query()->orderBy('name')->get(['id', 'state_id', 'name']),
        ];
    }
}
