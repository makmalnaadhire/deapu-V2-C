<?php

namespace Database\Seeders;

use App\Models\Region;
use Illuminate\Database\Seeder;

class RegionSeeder extends Seeder
{
    public function run(): void
    {
        $regions = [
            ['kode' => 'PPU', 'nama' => 'Kabupaten Penajam Paser Utara'],
            ['kode' => 'KUKAR', 'nama' => 'Kabupaten Kutai Kartanegara'],
            ['kode' => 'BPN', 'nama' => 'Kota Balikpapan'],
            ['kode' => 'SMD', 'nama' => 'Kota Samarinda'],
        ];

        foreach ($regions as $region) {
            Region::updateOrCreate(
                ['kode' => $region['kode']],
                ['nama' => $region['nama']]
            );
        }
    }
}
