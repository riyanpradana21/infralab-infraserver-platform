<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InfraAuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_seeded_admin_can_login_and_view_dashboard(): void
    {
        $admin = User::where('email', 'admin@infra.local')->firstOrFail();

        $this->actingAs($admin)
            ->get('/')
            ->assertOk()
            ->assertSee('SIMULATION MODE');
    }

    public function test_viewer_cannot_access_system_users_management(): void
    {
        $viewer = User::where('email', 'viewer@infra.local')->firstOrFail();

        $this->actingAs($viewer)
            ->get('/system/users')
            ->assertForbidden();
    }

    public function test_admin_can_access_system_users_management(): void
    {
        $admin = User::where('email', 'admin@infra.local')->firstOrFail();

        $this->actingAs($admin)
            ->get('/system/users')
            ->assertOk();
    }
}
