<?php

declare(strict_types=1);

namespace App\Concerns;

use App\Models\License;
use Illuminate\Foundation\Http\FormRequest;

trait SyncsLicenseBrands
{
    /**
     * Replace the license's brand names with the submitted list.
     */
    protected function syncBrands(License $license, FormRequest $request): void
    {
        /** @var list<string> $names */
        $names = $request->validated('brands') ?? [];

        $license->brands()->delete();

        foreach ($names as $name) {
            $license->brands()->create(['name' => $name]);
        }
    }
}
