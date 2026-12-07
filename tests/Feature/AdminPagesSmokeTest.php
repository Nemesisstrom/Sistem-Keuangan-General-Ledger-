<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminPagesSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public static function adminPagesProvider(): array
    {
        return [
            'dashboard'            => ['/dashboard'],
            'chart of accounts'    => ['/admin/chart-of-accounts'],
            'journals'             => ['/admin/journals'],
            'journal reversals'    => ['/admin/journals/reversals'],
            'cash transactions'    => ['/admin/cash-transactions'],
            'adjustments'          => ['/admin/adjustments'],
            'bank reconciliations' => ['/admin/bank-reconciliations'],
            'taxes'                => ['/admin/taxes'],
            'payrolls'             => ['/admin/payrolls'],
            'approvals'            => ['/admin/approvals'],
            'users'                => ['/admin/users'],
            'branches'             => ['/admin/branches'],
            'report general ledger'=> ['/admin/reports/general-ledger'],
            'report profit loss'   => ['/admin/reports/profit-loss'],
            'report balance sheet' => ['/admin/reports/balance-sheet'],
            'report tax'           => ['/admin/reports/tax'],
            'report payroll'       => ['/admin/reports/payroll'],
        ];
    }

    #[DataProvider('adminPagesProvider')]
    public function test_superadmin_can_render_all_blade_pages_without_errors(string $url): void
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

        $this->actingAs($superadmin)
            ->get($url)
            ->assertOk();
    }

    public function test_guest_is_redirected_to_login_from_admin_pages(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/admin/journals')->assertRedirect('/login');
        $this->get('/admin/approvals')->assertRedirect('/login');
    }

    public function test_akuntan_cannot_access_superadmin_restricted_pages(): void
    {
        $branch = Branch::create([
            'code'      => 'JKT',
            'name'      => 'Cabang Jakarta',
            'is_active' => true,
        ]);

        $akuntan = User::factory()->create([
            'branch_id'         => $branch->id,
            'is_active'         => true,
            'email_verified_at' => now(),
        ]);
        $akuntan->assignRole('akuntan');

        $this->actingAs($akuntan)->get('/admin/users')->assertForbidden();
        $this->actingAs($akuntan)->get('/admin/branches')->assertForbidden();
        $this->actingAs($akuntan)->get('/admin/chart-of-accounts')->assertForbidden();
    }
}
