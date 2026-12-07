<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\ChartOfAccount;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JournalEntryAndRbacTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branch;
    protected User $superadmin;
    protected User $kepalaCabang;
    protected User $akuntan;
    protected ChartOfAccount $cashAccount;
    protected ChartOfAccount $capitalAccount;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->branch = Branch::create([
            'code'      => 'PST',
            'name'      => 'Kantor Pusat',
            'is_active' => true,
        ]);

        $this->superadmin = User::factory()->create([
            'branch_id'         => $this->branch->id,
            'is_active'         => true,
            'email_verified_at' => now(),
        ]);
        $this->superadmin->assignSystemRole('superadmin');

        $this->kepalaCabang = User::factory()->create([
            'branch_id'         => $this->branch->id,
            'is_active'         => true,
            'email_verified_at' => now(),
        ]);
        $this->kepalaCabang->assignSystemRole('kepala_cabang');

        $this->akuntan = User::factory()->create([
            'branch_id'         => $this->branch->id,
            'is_active'         => true,
            'email_verified_at' => now(),
        ]);
        $this->akuntan->assignSystemRole('akuntan');

        $this->cashAccount = ChartOfAccount::create([
            'code'           => '1101',
            'name'           => 'Kas Besar',
            'type'           => 'asset',
            'normal_balance' => 'debit',
            'is_active'      => true,
        ]);

        $this->capitalAccount = ChartOfAccount::create([
            'code'           => '3101',
            'name'           => 'Modal Disetor',
            'type'           => 'equity',
            'normal_balance' => 'credit',
            'is_active'      => true,
        ]);
    }

    public function test_akuntan_dapat_menginput_jurnal_umum_berimbang(): void
    {
        $response = $this->actingAs($this->akuntan)
            ->post(route('admin.journals.store'), [
                'journal_date' => now()->toDateString(),
                'branch_id'    => $this->branch->id,
                'description'  => 'Setoran Modal Awal',
                'items'        => [
                    [
                        'account_id' => $this->cashAccount->id,
                        'debit'      => 10000000,
                        'credit'     => 0,
                    ],
                    [
                        'account_id' => $this->capitalAccount->id,
                        'debit'      => 0,
                        'credit'     => 10000000,
                    ],
                ],
            ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $this->assertDatabaseHas('journals', [
            'description' => 'Setoran Modal Awal',
            'branch_id'   => $this->branch->id,
        ]);
    }

    public function test_jurnal_tidak_berimbang_ditolak_oleh_validasi(): void
    {
        $response = $this->actingAs($this->akuntan)
            ->post(route('admin.journals.store'), [
                'journal_date' => now()->toDateString(),
                'branch_id'    => $this->branch->id,
                'description'  => 'Jurnal Tidak Balance',
                'items'        => [
                    [
                        'account_id' => $this->cashAccount->id,
                        'debit'      => 10000000,
                        'credit'     => 0,
                    ],
                    [
                        'account_id' => $this->capitalAccount->id,
                        'debit'      => 0,
                        'credit'     => 5000000,
                    ],
                ],
            ]);

        $response->assertSessionHasErrors();
        $this->assertDatabaseMissing('journals', [
            'description' => 'Jurnal Tidak Balance',
        ]);
    }

    public function test_rbac_tiga_role_membatasi_akses_modul_eksklusif_superadmin(): void
    {
        $this->actingAs($this->akuntan)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($this->kepalaCabang)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($this->superadmin)->get(route('admin.users.index'))->assertOk();
    }
}
