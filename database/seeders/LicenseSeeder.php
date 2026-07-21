<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\BendingClass;
use App\Models\Company;
use App\Models\License;
use App\Models\Standard;
use App\Models\User;
use Illuminate\Database\Seeder;

final class LicenseSeeder extends Seeder
{
    /**
     * Seed a license for every company, each assigned to a quality
     * controller in the company's organisation.
     *
     * The quality controller emails are predictable (anzal@example.com,
     * basil@example.com, ...) so they can be used to log in during
     * development with the default factory password.
     */
    public function run(): void
    {
        $is303 = Standard::query()->where('code', 'IS 303')->firstOrFail();
        $is710 = Standard::query()->where('code', 'IS 710')->firstOrFail();

        $this->seedLicense('Ummany plywoods', $is303, 'Basil', 'basil@example.com');
        $this->seedLicense('Afnitha ply boards', $is303, 'Anzal', 'anzal@example.com');
        $this->seedLicense('Bisia plywoods', $is710, 'Sanju', 'sanju@example.com');
        $this->seedLicense('Ibson industries', $is303, 'Fahad', 'fahad@example.com');
        $this->seedLicense('Ibson plywoods', $is710, 'Nihal', 'nihal@example.com');
    }

    /**
     * Seed a license for the named company under the given standard,
     * assigned to a freshly created quality controller.
     */
    private function seedLicense(string $companyName, Standard $standard, string $qcName, string $qcEmail): void
    {
        $company = Company::query()->where('name', $companyName)->firstOrFail();
        $bendingClass = BendingClass::query()->inRandomOrder()->firstOrFail();

        License::factory()
            ->for($company)
            ->for($standard)
            ->for($bendingClass)
            ->for($this->createQualityControllerFor($company, $qcName, $qcEmail), 'qualityController')
            ->create(['expires_at' => now()->addYear()]);
    }

    /**
     * Create a quality controller user in the company's organisation.
     */
    private function createQualityControllerFor(Company $company, string $name, string $email): User
    {
        $qualityController = User::factory()->create([
            'name' => $name,
            'email' => $email,
            'organisation_id' => $company->organisation_id,
            'company_id' => $company->id,
        ]);
        $qualityController->assignRole(Role::QualityController->value);

        return $qualityController;
    }
}
