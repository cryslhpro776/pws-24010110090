<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Province;
use Illuminate\Database\Seeder;

class CitySeeder extends Seeder
{
    public function run(): void
    {
        $province = Province::where('code', 'JATIM')->firstOrFail();

        City::create([
            'province_id' => $province->id, 'code' => '35.78', 'name' => 'Kota Surabaya'
        ]);
        City::create([
            'province_id' => $province->id, 'code' => '35.73', 'name' => 'Kota Malang'
        ]);
        City::create([
            'province_id' => $province->id, 'code' => '35.15', 'name' => 'Kabupaten Sidoarjo'
        ]);
        City::create([
            'province_id' => $province->id, 'code' => '35.25', 'name' => 'Kabupaten Gresik'
        ]);
    }
}