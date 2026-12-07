<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoreUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_core_ui_renders_navigation_and_role_badge_for_authenticated_user(): void
    {
        $branch = Branch::create([
            'code'      => 'PST',
            'name'      => 'Kantor Pusat',
            'is_active' => true,
        ]);

        $superadmin = User::factory()->create([
            'branch_id'         => $branch->id,
            'is_active'         => true,
            'email_verified_at' => now(),
        ]);
        $superadmin->assignRole('superadmin');

        $response = $this->actingAs($superadmin)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('SIK &amp; Payroll', false)
            ->assertSee('Superadmin')
            ->assertSee('Pusat Approval');
    }

    public function test_guest_cannot_access_core_ui_dashboard(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }
}
