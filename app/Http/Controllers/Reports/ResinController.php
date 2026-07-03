<?php

namespace App\Http\Controllers\Reports;

use Inertia\Inertia;
use Inertia\Response;

class ResinController
{
    /**
     * Display the resin test reports page.
     */
    public function index(): Response
    {
        return Inertia::render('reports/Resin');
    }
}
