<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $pusat = Branch::where('code', 'CBG-001')->first()
            ?? Branch::first();

        $accounts = [
            [
                'email'       => 'superadmin@keuangan.com',
                'name'        => 'Administrator Keuangan',
                'password'    => Hash::make('admin123'),
                'role'        => 'superadmin',
                'base_salary' => 10000000,
            ],
            [
                'email'       => 'kepalacabang@keuangan.com',
                'name'        => 'Kepala Cabang',
                'password'    => Hash::make('Kepala123'),
                'role'        => 'kepala_cabang',
                'base_salary' => 8000000,
            ],
            [
                'email'       => 'akuntan@keuangan.com',
                'name'        => 'Staff Akuntan',
                'password'    => Hash::make('akuntan123'),
                'role'        => 'akuntan',
                'base_salary' => 5000000,
            ],
        ];

        foreach ($accounts as $account) {
            $user = User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name'              => $account['name'],
                    'password'          => $account['password'],
                    'email_verified_at' => now(),
                ]
            );

            $user->forceFill([
                'branch_id'         => $pusat?->id,
                'is_active'         => true,
                'base_salary'       => $account['base_salary'],
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();

            $user->assignSystemRole($account['role']);
        }
    }
}
