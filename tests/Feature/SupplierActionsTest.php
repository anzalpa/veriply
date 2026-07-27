<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Company;
use App\Models\Supplier;
use App\Enums\SupplierType;
use App\Models\Organisation;
use App\Actions\Suppliers\CreateSupplier;
use App\Actions\Suppliers\UpdateSupplier;
use Illuminate\Foundation\Testing\RefreshDatabase;

final class SupplierActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_supplier_owned_by_an_organisation()
    {
        $organisation = Organisation::factory()->create();

        $supplier = (new CreateSupplier)->handle($organisation, [
            'name' => 'Timber Traders',
            'type' => SupplierType::cases()[0],
        ]);

        $this->assertSame('Timber Traders', $supplier->name);
        $this->assertTrue($supplier->owner->is($organisation));
    }

    public function test_it_creates_a_supplier_owned_by_a_company()
    {
        $company = Company::factory()->create();

        $supplier = (new CreateSupplier)->handle($company, [
            'name' => 'Veneer Works',
            'type' => SupplierType::cases()[0],
        ]);

        $this->assertTrue($supplier->owner->is($company));
        $this->assertDatabaseHas('suppliers', [
            'id' => $supplier->id,
            'name' => 'Veneer Works',
        ]);
    }

    public function test_it_updates_a_supplier_and_returns_the_refreshed_model()
    {
        $supplier = Supplier::factory()->create(['name' => 'Old Name']);

        $updated = (new UpdateSupplier)->handle($supplier, ['name' => 'New Name']);

        $this->assertSame('New Name', $updated->name);
        $this->assertDatabaseHas('suppliers', [
            'id' => $supplier->id,
            'name' => 'New Name',
        ]);
    }
}
