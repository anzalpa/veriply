<?php

declare(strict_types=1);

namespace Tests\Feature\Reports;

use Tests\TestCase;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Illuminate\Foundation\Testing\RefreshDatabase;

final class ReportsNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_from_reports_routes(): void
    {
        $this->get(route('reports.resin'))
            ->assertRedirect(route('login'));

        $this->get(route('reports.quality'))
            ->assertRedirect(route('login'));

        $this->get(route('reports.product'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_all_report_categories(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $this->get(route('reports.resin'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('reports/Resin'));

        $this->get(route('reports.quality'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('reports/Quality'));

        $this->get(route('reports.product'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('reports/Product'));
    }
}
