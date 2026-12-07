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
            'branch_id' => $this->branchJakarta->id,
            'is_active' => true,
        ]);
        $this->superadmin->assignRole('superadmin');

        $this->kepalaCabangJkt = User::factory()->create([
            'branch_id' => $this->branchJakarta->id,
            'is_active' => true,
        ]);
        $this->kepalaCabangJkt->assignRole('kepala_cabang');

        $this->akuntanJkt = User::factory()->create([
            'branch_id' => $this->branchJakarta->id,
            'is_active' => true,
        ]);
        $this->akuntanJkt->assignRole('akuntan');

        $this->akuntanBks = User::factory()->create([
            'branch_id' => $this->branchBekasi->id,
            'is_active' => true,
        ]);
        $this->akuntanBks->assignRole('akuntan');
    }

    public function test_hanya_superadmin_yang_dapat_mengakses_manajemen_cabang_user_closing_dan_pengaturan_approval(): void
    {
        // Superadmin berhasil mengakses halaman eksklusif
        $this->actingAs($this->superadmin)
            ->get(route('admin.branches.index'))
            ->assertOk();

        $this->actingAs($this->superadmin)
            ->get(route('admin.users.index'))
            ->assertOk();

        // Kepala Cabang & Akuntan ditolak (403 Forbidden)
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
            'branch_id'        => $this->branchJakarta->id,
            'account_id'       => $coa->id,
            'transaction_date' => now()->toDateString(),
            'type'             => 'in',
            'amount'           => 5000000,
            'description'      => 'Penerimaan Kas Cabang Jakarta',
            'status'           => 'approved',
            'created_by'       => $this->akuntanJkt->id,
        ]);

        CashTransaction::create([
            'branch_id'        => $this->branchBekasi->id,
            'account_id'       => $coa->id,
            'transaction_date' => now()->toDateString(),
            'type'             => 'in',
            'amount'           => 7500000,
            'description'      => 'Penerimaan Kas Cabang Bekasi',
            'status'           => 'approved',
            'created_by'       => $this->akuntanBks->id,
        ]);

        // Kepala Cabang Jakarta hanya melihat transaksi Jakarta
        $this->actingAs($this->kepalaCabangJkt);
        $this->assertEquals(
            ['Penerimaan Kas Cabang Jakarta'],
            CashTransaction::pluck('description')->all()
        );

        // Akuntan Bekasi hanya melihat transaksi Bekasi
        $this->actingAs($this->akuntanBks);
        $this->assertEquals(
            ['Penerimaan Kas Cabang Bekasi'],
            CashTransaction::pluck('description')->all()
        );

        // Superadmin tanpa filter cabang melihat seluruh cabang
        $this->actingAs($this->superadmin);
        $this->assertEquals(2, CashTransaction::count());

        // Superadmin dengan session active_branch_id terfilter ke Bekasi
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
            'branch_id'        => $this->branchJakarta->id,
            'account_id'       => $coa->id,
            'transaction_date' => now()->toDateString(),
            'type'             => 'out',
            'amount'           => 25000000,
            'description'      => 'Pembayaran Vendor Besar',
            'status'           => 'submitted',
            'created_by'       => $this->akuntanJkt->id,
        ]);

        // 1. Akuntan dapat membuka halaman status approval namun ditolak jika mencoba menyetujui (403)
        $this->actingAs($this->akuntanJkt)
            ->get(route('admin.approvals.index'))
            ->assertOk();

        $this->actingAs($this->akuntanJkt)
            ->post(route('admin.approvals.approve', ['type' => 'cash', 'id' => $trxByAkuntan->id]))
            ->assertForbidden();

        // 2. Kepala Cabang dapat menyetujui transaksi yang dibuat oleh Akuntan di cabangnya
        $this->actingAs($this->kepalaCabangJkt)
            ->post(route('admin.approvals.approve', ['type' => 'cash', 'id' => $trxByAkuntan->id]))
            ->assertRedirect();

        $trxByAkuntan->refresh();
        $this->assertEquals('approved', $trxByAkuntan->status);
        $this->assertEquals($this->kepalaCabangJkt->id, $trxByAkuntan->approved_by);

        // 3. Anti Self-Approval: Kepala Cabang dilarang menyetujui transaksi yang dibuatnya sendiri
        $trxByKepalaCabang = CashTransaction::create([
            'branch_id'        => $this->branchJakarta->id,
            'account_id'       => $coa->id,
            'transaction_date' => now()->toDateString(),
            'type'             => 'out',
            'amount'           => 30000000,
            'description'      => 'Pengeluaran Langsung Kepala Cabang',
            'status'           => 'submitted',
            'created_by'       => $this->kepalaCabangJkt->id,
        ]);

        $this->actingAs($this->kepalaCabangJkt)
            ->post(route('admin.approvals.approve', ['type' => 'cash', 'id' => $trxByKepalaCabang->id]))
            ->assertSessionHasErrors('approval');

        $this->assertEquals('submitted', $trxByKepalaCabang->fresh()->status);

        // 4. Superadmin dapat menyetujui transaksi yang diajukan Kepala Cabang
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
            'branch_id'        => $this->branchJakarta->id,
            'account_id'       => $coa->id,
            'transaction_date' => now()->toDateString(),
            'type'             => 'out',
            'amount'           => 15000000,
            'description'      => 'Klaim Operasional Tanpa Kwitansi',
            'status'           => 'submitted',
            'created_by'       => $this->akuntanJkt->id,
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

    public function test_user_non_aktif_tidak_dapat_mengakses_dashboard(): void
    {
        $inactiveUser = User::factory()->create([
            'branch_id' => $this->branchJakarta->id,
            'is_active' => false,
        ]);
        $inactiveUser->assignRole('akuntan');

        $this->actingAs($inactiveUser)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }
}
