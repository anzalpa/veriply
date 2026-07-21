<?php

declare(strict_types=1);

namespace App\Concerns;

use App\Models\Consignee;
use App\Models\Country;
use App\Models\District;
use App\Models\State;
use Illuminate\Database\Eloquent\Collection;

trait ManagesConsignees
{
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
