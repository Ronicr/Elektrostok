<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    /** Data dummy untuk demo. */
    public function run(): void
    {
        $customers = [
            ['Andi Saputra', '081300001111', 'andi.saputra@mail.test', 'Jl. Kemuning No. 5, Palembang'],
            ['Siti Rahmawati', '081300002222', 'siti.rahma@mail.test', 'Jl. Angkatan 45 No. 18, Palembang'],
            ['CV Karya Mandiri', '0711-555606', 'admin@karyamandiri.test', 'Jl. Basuki Rahmat No. 40, Palembang'],
            ['PT Maju Bersama', '0711-555707', 'procurement@majubersama.test', 'Kawasan Industri Kertapati, Palembang'],
            ['Dewi Lestari', '081300003333', null, 'Perumahan Citra Grand Blok D-3, Palembang'],
        ];

        foreach ($customers as [$name, $phone, $email, $address]) {
            Customer::firstOrCreate(
                ['name' => $name],
                ['phone' => $phone, 'email' => $email, 'address' => $address]
            );
        }
    }
}
