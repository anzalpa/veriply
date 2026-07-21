<?php

declare(strict_types=1);

use App\Models\Company;
use App\Models\License;
use App\Models\Organisation;

it('exposes the licenses of all its companies', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    License::factory()->count(2)->for($company)->create();
    License::factory()->create();

    expect($organisation->licenses()->count())->toBe(2);
});
