<?php

namespace Database\Seeders;

use App\Models\CompanyProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        $this->createAdmin();

        CompanyProfile::firstOrCreate(['id' => 1], [
            'name' => 'PT Contoh Sejahtera',
            'code' => 'KREV',
            'npwp' => null,
            'address' => 'Jl. Contoh No. 1, Jakarta',
            'phone' => '+62 21 0000 0000',
            'email' => 'info@example.test',
            'logo_path' => null,
            'bank_account_info' => null,
            'default_terms' => 'Harga berlaku sesuai tanggal penawaran.',
            'default_tax_rate' => 11.00,
        ]);
    }

    /**
     * Create the Admin account from configured credentials.
     * Stop with a clear message when the password is not set.
     */
    protected function createAdmin(): void
    {
        $adminEmail = (string) config('app.admin.email');
        $adminPassword = config('app.admin.password');

        if (empty($adminPassword)) {
            throw new \RuntimeException(
                '[DatabaseSeeder] ADMIN_PASSWORD environment variable is required. '
                .'Set it in your .env file to create the default admin account.'
            );
        }

        $admin = User::firstOrCreate(
            ['email' => $adminEmail],
            [
                'name' => 'Admin',
                'email' => $adminEmail,
                'password' => Hash::make((string) $adminPassword),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $admin->assignRole('admin');
    }
}
