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
            'manage-adjustments',
            'manage-reconciliations',
            'manage-taxes',
            'manage-payrolls',
            'view-reports',

            // Workflow Persetujuan
            'approve-transactions',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // 1. Superadmin: Akses penuh lintas cabang
        $superadmin = Role::firstOrCreate(['name' => 'superadmin']);
        $superadmin->syncPermissions(Permission::all());

        // 2. Kepala Cabang: Operasional cabang & otoritas penuh approval cabang
        $kepalaCabang = Role::firstOrCreate(['name' => 'kepala_cabang']);
        $kepalaCabang->syncPermissions([
            'manage-coa',
            'manage-cash-transactions',
            'manage-journals',
            'manage-adjustments',
            'manage-reconciliations',
            'manage-taxes',
            'manage-payrolls',
            'view-reports',
            'approve-transactions',
        ]);

        // 3. Akuntan: Pelaksana pencatatan keuangan cabang (Maker, tanpa hak approve)
        $akuntan = Role::firstOrCreate(['name' => 'akuntan']);
        $akuntan->syncPermissions([
            'manage-coa',
            'manage-cash-transactions',
            'manage-journals',
            'manage-adjustments',
            'manage-reconciliations',
            'manage-taxes',
            'manage-payrolls',
            'view-reports',
        ]);
    }
}
