<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\City;
use App\Models\Province;

class CitySeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $province = Province::where('code', '13')->firstOrFail();

        City::firstOrCreate(
            ['code' => '1371'],
            ['province_id' => $province->id, 'name' => 'Kota Padang']
        );

        City::firstOrCreate(
            ['code' => '1372'],
            ['province_id' => $province->id, 'name' => 'Kota Solok']
        );

        City::firstOrCreate(
            ['code' => '1375'],
            ['province_id' => $province->id, 'name' => 'Kota Bukittinggi']
        );

        City::firstOrCreate(
            ['code' => '1376'],
            ['province_id' => $province->id, 'name' => 'Kota Payakumbuh']
        );
    }
}
