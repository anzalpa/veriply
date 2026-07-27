<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

final class HomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_visiting_the_root_are_redirected_to_the_login_page()
    {
        $response = $this->get(route('home'));
        $response->assertRedirect(route('dashboard'));

        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_authenticated_users_visiting_the_root_are_redirected_to_the_dashboard()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('home'));
        $response->assertRedirect(route('dashboard'));
    }
}
