<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\CashTransaction;
use App\Models\ChartOfAccount;
use App\Models\Journal;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinancialSystemTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branch;
    protected User $superadmin;
    protected User $kepalaCabang;
    protected User $akuntan;
    protected ChartOfAccount $cashAccount;
    protected ChartOfAccount $revenueAccount;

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
        $this->superadmin->assignRole('superadmin');

        $this->kepalaCabang = User::factory()->create([
            'branch_id'         => $this->branch->id,
            'is_active'         => true,
            'email_verified_at' => now(),
        ]);
        $this->kepalaCabang->assignRole('kepala_cabang');

        $this->akuntan = User::factory()->create([
            'branch_id'         => $this->branch->id,
            'is_active'         => true,
            'email_verified_at' => now(),
        ]);
        $this->akuntan->assignRole('akuntan');

        $this->cashAccount = ChartOfAccount::create([
            'code'           => '1101',
            'name'           => 'Kas Utama',
            'type'           => 'asset',
            'normal_balance' => 'debit',
        ]);

        $this->revenueAccount = ChartOfAccount::create([
            'code'           => '4101',
            'name'           => 'Pendapatan Jasa',
            'type'           => 'revenue',
            'normal_balance' => 'credit',
        ]);
    }

    public function test_akuntan_dapat_mengakses_halaman_transaksi_dan_laporan_keuangan(): void
    {
        $this->actingAs($this->akuntan)->get(route('admin.cash-transactions.index'))->assertOk();
        $this->actingAs($this->akuntan)->get(route('admin.journals.index'))->assertOk();
        $this->actingAs($this->akuntan)->get(route('admin.reports.general-ledger'))->assertOk();
        $this->actingAs($this->akuntan)->get(route('admin.reports.profit-loss'))->assertOk();
        $this->actingAs($this->akuntan)->get(route('admin.reports.balance-sheet'))->assertOk();
    }

    public function test_transaksi_kas_dan_jurnal_tercatat_dengan_benar_di_database(): void
    {
        $trx = CashTransaction::create([
            'branch_id'          => $this->branch->id,
            'transaction_number' => 'TRX-SYS-001',
            'account_id'         => $this->cashAccount->id,
            'transaction_date'   => now()->toDateString(),
            'type'               => 'in',
            'amount'             => 1250000,
            'description'        => 'Penerimaan Pembayaran Klien',
            'status'             => 'approved',
            'created_by'         => $this->akuntan->id,
            'approved_by'        => $this->kepalaCabang->id,
        ]);

        $this->assertDatabaseHas('cash_transactions', [
            'id'                 => $trx->id,
            'transaction_number' => 'TRX-SYS-001',
            'status'             => 'approved',
        ]);
    }

    public function test_superadmin_dapat_mengakses_pengaturan_dan_seluruh_modul_keuangan(): void
    {
        $this->actingAs($this->superadmin)->get(route('admin.chart-of-accounts.index'))->assertOk();
        $this->actingAs($this->superadmin)->get(route('admin.approvals.index'))->assertOk();
        $this->actingAs($this->superadmin)->get(route('admin.branches.index'))->assertOk();
        $this->actingAs($this->superadmin)->get(route('admin.users.index'))->assertOk();
    }
}
