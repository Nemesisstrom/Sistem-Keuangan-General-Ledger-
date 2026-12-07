<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $guardName = config('auth.defaults.guard', 'web');

        $permissions = [
            // Manajemen Sistem & Organisasi
            'manage-branches',
            'manage-users',
            'manage-approval-settings',
            'year-end-closing',
            'hard-delete-records',

            // Operasional Akuntansi
            'manage-coa',
            'manage-cash-transactions',
            'manage-journals',
            'reverse-journals',
            'manage-adjustments',
            'manage-bank-reconciliations',
            'process-taxes',
            'manage-payrolls',

            // Laporan Keuangan
            'view-reports',
            'view-reports-general-ledger',
            'view-reports-profit-loss',
            'view-reports-balance-sheet',
            'view-reports-tax',
            'view-reports-payroll',

            // Workflow Persetujuan
            'approve-transactions',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name'       => $permission,
                'guard_name' => $guardName,
            ]);
        }

        $operationalPermissions = [
            'manage-coa',
            'manage-cash-transactions',
            'manage-journals',
            'reverse-journals',
            'manage-adjustments',
            'manage-bank-reconciliations',
            'process-taxes',
            'manage-payrolls',
            'view-reports',
            'view-reports-general-ledger',
            'view-reports-profit-loss',
            'view-reports-balance-sheet',
            'view-reports-tax',
            'view-reports-payroll',
        ];

        // 1. Superadmin: Akses penuh lintas cabang
        $superadmin = Role::firstOrCreate([
            'name'       => 'superadmin',
            'guard_name' => $guardName,
        ]);
        $superadmin->syncPermissions(Permission::where('guard_name', $guardName)->get());

        // 2. Kepala Cabang: Operasional cabang & otoritas penuh approval cabang
        $kepalaCabang = Role::firstOrCreate([
            'name'       => 'kepala_cabang',
            'guard_name' => $guardName,
        ]);
        $kepalaCabang->syncPermissions([
            ...$operationalPermissions,
            'approve-transactions',
        ]);

        // 3. Akuntan: Pelaksana pencatatan keuangan cabang (Maker, tanpa hak approve)
        $akuntan = Role::firstOrCreate([
            'name'       => 'akuntan',
            'guard_name' => $guardName,
        ]);
        $akuntan->syncPermissions($operationalPermissions);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
