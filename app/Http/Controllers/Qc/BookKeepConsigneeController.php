<?php

declare(strict_types=1);

namespace App\Http\Controllers\Qc;

use App\Http\Requests\ConsigneeRequest;
use Illuminate\Http\JsonResponse;

final class BookKeepConsigneeController
{
    /**
     * Create a company consignee from the book keep page's modal and
     * return it for the consignee dropdown.
     */
    public function store(ConsigneeRequest $request): JsonResponse
    {
        $company = $request->user()?->company;

        abort_if($company === null, 403);

        $consignee = $company->consignees()->create($request->validated());

        return response()->json([
            'consignee' => [
                'id' => $consignee->id,
                'name' => $consignee->name,
            ],
        ], 201);
    }
}
