<?php

namespace Database\Seeders;

use App\Models\Supplier;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    /** Seluruh data di bawah ini fiktif (data dummy untuk keperluan demo). */
    public function run(): void
    {
        $suppliers = [
            ['PT Sumatera Teknologi Mandiri', 'Hendra Wijaya', '0711-555101', 'sales@stm-supplier.test', 'Jl. Jenderal Sudirman No. 12, Palembang'],
            ['CV Mitra Digital Jaya', 'Lina Marlina', '021-555202', 'order@mitradigital.test', 'Jl. Mangga Dua Raya Blok C-5, Jakarta Utara'],
            ['PT Indo Elektrindo Utama', 'Agus Santoso', '031-555303', 'info@indoelektrindo.test', 'Jl. Rungkut Industri III No. 8, Surabaya'],
            ['UD Sinar Elektronik', 'Tan Wei Ming', '0711-555404', 'sinar@sinarelektronik.test', 'Pasar 16 Ilir Blok B-21, Palembang'],
            ['PT Hasta Distribusi Gadget', 'Dewi Anggraini', '022-555505', 'cs@hastagadget.test', 'Jl. Kopo Permai No. 77, Bandung'],
        ];

        foreach ($suppliers as [$name, $contact, $phone, $email, $address]) {
            Supplier::firstOrCreate(
                ['name' => $name],
                ['contact_person' => $contact, 'phone' => $phone, 'email' => $email, 'address' => $address]
            );
        }
    }
}
