<?php

declare(strict_types=1);

namespace App\Http\Controllers\Company;

use App\Concerns\BuildsLicenseRoomContext;
use App\Models\Company;
use App\Models\License;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class LicenseReportController
{
    use BuildsLicenseRoomContext;

    /**
     * Show the resin reports for a license.
     */
    public function resin(Company $company, License $license): Response
    {
        return $this->render($company, $license, 'reports/Resin');
    }

    /**
     * Show the quality reports for a license.
     */
    public function quality(Company $company, License $license): Response
    {
        return $this->render($company, $license, 'reports/Quality');
    }

    /**
     * Show the product reports for a license.
     */
    public function product(Company $company, License $license): Response
    {
        return $this->render($company, $license, 'reports/Product');
    }

    /**
     * Render a report page within the license room context.
     */
    private function render(Company $company, License $license, string $page): Response
    {
        Gate::authorize('view', $company);
        Gate::authorize('view', $license);

        return Inertia::render($page, $this->licenseRoomProps($company, $license));
    }
}
