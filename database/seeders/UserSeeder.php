<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $pusat = Branch::where('code', 'CBG-001')->first();

        // 1. Superadmin (Administrator Keuangan)
        $superadmin = User::updateOrCreate(
            ['email' => 'superadmin@keuangan.com'],
            [
                'name'              => 'Administrator Keuangan',
                'password'          => bcrypt('admin123'),
                'email_verified_at' => now(),
            ]
        );
        $superadmin->forceFill([
            'branch_id'         => $pusat?->id,
            'is_active'         => true,
            'base_salary'       => 10000000,
            'email_verified_at' => now(),
        ])->save();
        $superadmin->assignSystemRole('superadmin');

        // 2. Kepala Cabang
        $kepalaCabang = User::updateOrCreate(
            ['email' => 'kepalacabang@keuangan.com'],
            [
                'name'              => 'Kepala Cabang',
                'password'          => bcrypt('Kepala123'),
                'email_verified_at' => now(),
            ]
        );
        $kepalaCabang->forceFill([
            'branch_id'         => $pusat?->id,
            'is_active'         => true,
            'base_salary'       => 8000000,
            'email_verified_at' => now(),
        ])->save();
        $kepalaCabang->assignSystemRole('kepala_cabang');

        // 3. Akuntan
        $akuntan = User::updateOrCreate(
            ['email' => 'akuntan@keuangan.com'],
            [
                'name'              => 'Staff Akuntan',
                'password'          => bcrypt('akuntan123'),
                'email_verified_at' => now(),
            ]
        );
        $akuntan->forceFill([
            'branch_id'         => $pusat?->id,
            'is_active'         => true,
            'base_salary'       => 5000000,
            'email_verified_at' => now(),
        ])->save();
        $akuntan->assignSystemRole('akuntan');
    }
}
