<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [
                'name' => 'Administrator AKTIVAEO',
                'email' => 'admin@eventku.com',
                'role' => 'admin',
                'telepon' => '081234567890',
                'alamat' => 'Jakarta, Indonesia',
            ],
            [
                'name' => 'Staff Operasional',
                'email' => 'staff@eventku.com',
                'role' => 'staff',
                'telepon' => '081234567891',
                'alamat' => 'Jakarta, Indonesia',
            ],
            [
                'name' => 'Finance AKTIVAEO',
                'email' => 'finance@eventku.com',
                'role' => 'finance',
                'telepon' => '081234567892',
                'alamat' => 'Jakarta, Indonesia',
            ],
            [
                'name' => 'Budi Santoso',
                'email' => 'customer@eventku.com',
                'role' => 'customer',
                'telepon' => '089876543210',
                'alamat' => 'Bandung, Jawa Barat',
            ],
            [
                'name' => 'Siti Rahma',
                'email' => 'customer2@eventku.com',
                'role' => 'customer',
                'telepon' => '089876543211',
                'alamat' => 'Yogyakarta, Indonesia',
            ],
        ];

        foreach ($accounts as $account) {
            $user = User::where('email', $account['email'])->first();

            if ($user) {
                $user->update($account + ['status' => 'active']);

                continue;
            }

            User::create($account + [
                'password' => Hash::make('password123'),
                'status' => 'active',
            ]);
        }
    }
}
