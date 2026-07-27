<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\Role;
use App\Models\User;
use App\Models\License;
use Inertia\Middleware;
use Illuminate\Http\Request;

final class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
                'roles' => $request->user()?->getRoleNames() ?? [],
                'organisation' => $request->user()?->organisation?->only(['id', 'name', 'color']),
                'qcContext' => $this->qualityControllerContext($request->user()),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * The quality controller's assigned licenses and their companies, shared
     * on every page so the header switchers stay populated across the whole
     * QC workflow.
     *
     * @return array{licenses: array<int, array<string, mixed>>, companies: list<array<string, mixed>>}|null
     */
    private function qualityControllerContext(?User $user): ?array
    {
        if (! $user instanceof User || ! $user->hasRole(Role::QualityController->value)) {
            return null;
        }

        $licenses = $user->assignedLicenses()
            ->with(['standard:id,code', 'company:id,name,color'])
            ->latest('id')
            ->get();

        $companies = [];

        foreach ($licenses as $license) {
            if ($license->company !== null) {
                $companies[$license->company->id] = $license->company->only(['id', 'name', 'color']);
            }
        }

        return [
            'licenses' => $licenses
                ->map(fn (License $license): array => [
                    'id' => $license->id,
                    'standard' => $license->standard?->code,
                    'color' => $license->color?->value,
                    'company' => $license->company?->only(['id', 'name', 'color']),
                ])
                ->values()
                ->all(),
            'companies' => array_values($companies),
        ];
    }
}
