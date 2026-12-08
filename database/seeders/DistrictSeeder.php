<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\District;
use Illuminate\Database\Seeder;

class DistrictSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
         $surabaya = City::where('code', '35.78')->firstOrFail();
        $malang = City::where('code', '35.73')->firstOrFail();
        $sidoarjo = City::where('code', '35.15')->firstOrFail();
        $gresik = City::where('code', '35.25')->firstOrFail();

        District::create(['city_id' => $surabaya->id, 'code' => '35.78.01', 'name' => 'Karang Pilang']);
        District::create(['city_id' => $surabaya->id, 'code' => '35.78.02', 'name' => 'Wonocolo']);

        District::create(['city_id' => $malang->id, 'code' => '35.73.01', 'name' => 'Kedungkandang']);
        District::create(['city_id' => $malang->id, 'code' => '35.73.02', 'name' => 'Sukun']);

        District::create(['city_id' => $sidoarjo->id, 'code' => '35.15.01', 'name' => 'Tarik']);
        District::create(['city_id' => $sidoarjo->id, 'code' => '35.15.02', 'name' => 'Prambon']);

        District::create(['city_id' => $gresik->id, 'code' => '35.25.01', 'name' => 'Wringinanom']);
        District::create(['city_id' => $gresik->id, 'code' => '35.25.02', 'name' => 'Driyorejo']);
    }
}
