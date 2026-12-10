<?php

namespace Database\Seeders;

use App\Models\CompanyProfile;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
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
}
