<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\City;
use App\Models\District;

class DistrictSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Mengambil data kota berdasarkan kode
        $padang = City::where('code', '1371')->firstOrFail();
        $solok = City::where('code', '1372')->firstOrFail();
        $bukittinggi = City::where('code', '1375')->firstOrFail();
        $payakumbuh = City::where('code', '1376')->firstOrFail();

        // Kecamatan Kota Padang
        District::firstOrCreate(
            ['code' => '1371010'],
            ['city_id' => $padang->id, 'name' => 'Bungus Teluk Kabung']
        );

        District::firstOrCreate(
            ['code' => '1371020'],
            ['city_id' => $padang->id, 'name' => 'Lubuk Begalung']
        );

        // Kecamatan Kota Solok
        District::firstOrCreate(
            ['code' => '1372010'],
            ['city_id' => $solok->id, 'name' => 'Lubuk Sikarah']
        );

        District::firstOrCreate(
            ['code' => '1372020'],
            ['city_id' => $solok->id, 'name' => 'Tanjung Harapan']
        );

        // Kecamatan Kota Bukittinggi
        District::firstOrCreate(
            ['code' => '1375010'],
            ['city_id' => $bukittinggi->id, 'name' => 'Guguk Panjang']
        );

        District::firstOrCreate(
            ['code' => '1375020'],
            ['city_id' => $bukittinggi->id, 'name' => 'Mandiangin Koto Selayan']
        );

        // Kecamatan Kota Payakumbuh
        District::firstOrCreate(
            ['code' => '1376010'],
            ['city_id' => $payakumbuh->id, 'name' => 'Payakumbuh Barat']
        );

        District::firstOrCreate(
            ['code' => '1376020'],
            ['city_id' => $payakumbuh->id, 'name' => 'Payakumbuh Timur']
        );
    }
}
