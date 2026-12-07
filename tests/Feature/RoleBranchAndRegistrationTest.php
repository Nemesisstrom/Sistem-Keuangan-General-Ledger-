<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\CashTransaction;
use App\Models\ChartOfAccount;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleBranchAndRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branchJakarta;
    protected Branch $branchBekasi;
    protected User $superadmin;
    protected User $kepalaCabangJkt;
    protected User $akuntanJkt;
    protected User $akuntanBks;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->branchJakarta = Branch::create([
            'code'      => 'JKT',
            'name'      => 'Cabang Jakarta',
            'is_active' => true,
        ]);

        $this->branchBekasi = Branch::create([
            'code'      => 'BKS',
            'name'      => 'Cabang Bekasi',
            'is_active' => true,
        ]);

        $this->superadmin = User::factory()->create([
            'branch_id'         => $this->branchJakarta->id,
            'is_active'         => true,
            'email_verified_at' => now(),
        ]);
        $this->superadmin->assignRole('superadmin');

        $this->kepalaCabangJkt = User::factory()->create([
            'branch_id'         => $this->branchJakarta->id,
            'is_active'         => true,
            'email_verified_at' => now(),
        ]);
        $this->kepalaCabangJkt->assignRole('kepala_cabang');

        $this->akuntanJkt = User::factory()->create([
            'branch_id'         => $this->branchJakarta->id,
            'is_active'         => true,
            'email_verified_at' => now(),
        ]);
        $this->akuntanJkt->assignRole('akuntan');

        $this->akuntanBks = User::factory()->create([
            'branch_id'         => $this->branchBekasi->id,
            'is_active'         => true,
            'email_verified_at' => now(),
        ]);
        $this->akuntanBks->assignRole('akuntan');
    }

    public function test_hanya_superadmin_yang_dapat_mengakses_manajemen_cabang_user_closing_dan_pengaturan_approval(): void
    {
        $this->actingAs($this->superadmin)
            ->get(route('admin.branches.index'))
            ->assertOk();

        $this->actingAs($this->superadmin)
            ->get(route('admin.users.index'))
            ->assertOk();

        foreach ([$this->kepalaCabangJkt, $this->akuntanJkt] as $nonSuperadmin) {
            $this->actingAs($nonSuperadmin)
                ->get(route('admin.branches.index'))
                ->assertForbidden();

            $this->actingAs($nonSuperadmin)
                ->get(route('admin.users.index'))
                ->assertForbidden();

            $this->actingAs($nonSuperadmin)
                ->post(route('admin.closing.year-end'))
                ->assertForbidden();

            $this->actingAs($nonSuperadmin)
                ->put(route('admin.approvals.settings.update'), ['settings' => []])
                ->assertForbidden();
        }
    }

    public function test_isolasi_cabang_mengunci_kepala_cabang_dan_akuntan_pada_cabangnya_sendiri_sedangkan_superadmin_lintas_cabang(): void
    {
        $coa = ChartOfAccount::create([
            'code'           => '1101',
            'name'           => 'Kas Besar',
            'type'           => 'asset',
            'normal_balance' => 'debit',
        ]);

        CashTransaction::create([
            'branch_id'          => $this->branchJakarta->id,
            'transaction_number' => 'TRX-JKT-001',
            'account_id'         => $coa->id,
            'transaction_date'   => now()->toDateString(),
            'type'               => 'in',
            'amount'             => 5000000,
            'description'        => 'Penerimaan Kas Cabang Jakarta',
            'status'             => 'approved',
            'created_by'         => $this->akuntanJkt->id,
        ]);

        CashTransaction::create([
            'branch_id'          => $this->branchBekasi->id,
            'transaction_number' => 'TRX-BKS-001',
            'account_id'         => $coa->id,
            'transaction_date'   => now()->toDateString(),
            'type'               => 'in',
            'amount'             => 7500000,
            'description'        => 'Penerimaan Kas Cabang Bekasi',
            'status'             => 'approved',
            'created_by'         => $this->akuntanBks->id,
        ]);

        $this->actingAs($this->kepalaCabangJkt);
        $this->assertEquals(
            ['Penerimaan Kas Cabang Jakarta'],
            CashTransaction::pluck('description')->all()
        );

        $this->actingAs($this->akuntanBks);
        $this->assertEquals(
            ['Penerimaan Kas Cabang Bekasi'],
            CashTransaction::pluck('description')->all()
        );

        $this->actingAs($this->superadmin);
        $this->assertEquals(2, CashTransaction::count());

        session(['active_branch_id' => $this->branchBekasi->id]);
        $this->assertEquals(
            ['Penerimaan Kas Cabang Bekasi'],
            CashTransaction::pluck('description')->all()
        );
    }

    public function test_workflow_approval_dan_anti_self_approval(): void
    {
        $coa = ChartOfAccount::create([
            'code'           => '1102',
            'name'           => 'Bank BCA',
            'type'           => 'asset',
            'normal_balance' => 'debit',
        ]);

        $trxByAkuntan = CashTransaction::create([
            'branch_id'          => $this->branchJakarta->id,
            'transaction_number' => 'TRX-JKT-002',
            'account_id'         => $coa->id,
            'transaction_date'   => now()->toDateString(),
            'type'               => 'out',
            'amount'             => 25000000,
            'description'        => 'Pembayaran Vendor Besar',
            'status'             => 'submitted',
            'created_by'         => $this->akuntanJkt->id,
        ]);

        // 1. Akuntan bisa buka halaman approval namun dilarang approve (403)
        $this->actingAs($this->akuntanJkt)
            ->get(route('admin.approvals.index'))
            ->assertOk();

        $this->actingAs($this->akuntanJkt)
            ->post(route('admin.approvals.approve', ['type' => 'cash', 'id' => $trxByAkuntan->id]))
            ->assertForbidden();

        // 2. Kepala Cabang menyetujui transaksi Akuntan
        $this->actingAs($this->kepalaCabangJkt)
            ->post(route('admin.approvals.approve', ['type' => 'cash', 'id' => $trxByAkuntan->id]))
            ->assertRedirect();

        $trxByAkuntan->refresh();
        $this->assertEquals('approved', $trxByAkuntan->status);
        $this->assertEquals($this->kepalaCabangJkt->id, $trxByAkuntan->approved_by);

        // 3. Anti Self-Approval: Kepala Cabang dilarang menyetujui transaksi miliknya sendiri
        $trxByKepalaCabang = CashTransaction::create([
            'branch_id'          => $this->branchJakarta->id,
            'transaction_number' => 'TRX-JKT-003',
            'account_id'         => $coa->id,
            'transaction_date'   => now()->toDateString(),
            'type'               => 'out',
            'amount'             => 30000000,
            'description'        => 'Pengeluaran Langsung Kepala Cabang',
            'status'             => 'submitted',
            'created_by'         => $this->kepalaCabangJkt->id,
        ]);

        $this->actingAs($this->kepalaCabangJkt)
            ->post(route('admin.approvals.approve', ['type' => 'cash', 'id' => $trxByKepalaCabang->id]))
            ->assertSessionHasErrors('approval');

        $this->assertEquals('submitted', $trxByKepalaCabang->fresh()->status);

        // 4. Superadmin menyetujui transaksi Kepala Cabang
        $this->actingAs($this->superadmin)
            ->post(route('admin.approvals.approve', ['type' => 'cash', 'id' => $trxByKepalaCabang->id]))
            ->assertRedirect();

        $trxByKepalaCabang->refresh();
        $this->assertEquals('approved', $trxByKepalaCabang->status);
        $this->assertEquals($this->superadmin->id, $trxByKepalaCabang->approved_by);
    }

    public function test_kepala_cabang_dapat_menolak_transaksi_beserta_alasan_penolakan(): void
    {
        $coa = ChartOfAccount::create([
            'code'           => '1103',
            'name'           => 'Kas Kecil',
            'type'           => 'asset',
            'normal_balance' => 'debit',
        ]);

        $trx = CashTransaction::create([
            'branch_id'          => $this->branchJakarta->id,
            'transaction_number' => 'TRX-JKT-004',
            'account_id'         => $coa->id,
            'transaction_date'   => now()->toDateString(),
            'type'               => 'out',
            'amount'             => 15000000,
            'description'        => 'Klaim Operasional Tanpa Kwitansi',
            'status'             => 'submitted',
            'created_by'         => $this->akuntanJkt->id,
        ]);

        $this->actingAs($this->kepalaCabangJkt)
            ->post(route('admin.approvals.reject', ['type' => 'cash', 'id' => $trx->id]), [
                'rejection_reason' => 'Mohon lampirkan faktur pajak dan bukti transfer.',
            ])
            ->assertRedirect();

        $trx->refresh();
        $this->assertEquals('rejected', $trx->status);
        $this->assertEquals($this->kepalaCabangJkt->id, $trx->approved_by);
        $this->assertEquals('Mohon lampirkan faktur pajak dan bukti transfer.', $trx->rejection_reason);
    }
}
