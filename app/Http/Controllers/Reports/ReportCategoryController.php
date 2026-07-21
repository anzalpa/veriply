<?php

declare(strict_types=1);

namespace App\Http\Controllers\Reports;

use Inertia\Inertia;
use Inertia\Response;

final class ReportCategoryController
{
    public function resin(): Response
    {
        return Inertia::render('reports/Resin');
    }

    public function quality(): Response
    {
        return Inertia::render('reports/Quality');
    }

    public function product(): Response
    {
        return Inertia::render('reports/Product');
    }
}
