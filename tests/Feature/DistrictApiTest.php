<?php

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function districtApiUser(string $role): User
{
    $user = User::factory()->create();

    $user->forceFill(['role' => $role])->save();

    return $user;
}

function districtApiCity(): City
{
    $province = Province::create([
        'code' => 'DISTPROV',
        'name' => 'Provinsi Pengujian District',
    ]);

    return City::create([
        'province_id' => $province->id,
        'code' => 'DISTCITY',
        'name' => 'Kota Pengujian District',
    ]);
}

test('pengguna belum login tidak dapat melihat daftar district', function () {
    $this->getJson('/api/districts')->assertUnauthorized();
});

test('user yang login dapat melihat daftar district', function () {
    $this->actingAs(districtApiUser('user'), 'api')
        ->getJson('/api/districts')
        ->assertOk();
});

test('admin dapat menambahkan district', function () {
    $city = districtApiCity();

    $this->actingAs(districtApiUser('admin'), 'api');

    $this->postJson('/api/districts', [
        'city_id' => $city->id,
        'code' => 'TESTDIST01',
        'name' => 'Kecamatan Pengujian',
    ])->assertCreated();

    $this->assertDatabaseHas('districts', [
        'code' => 'TESTDIST01',
        'name' => 'Kecamatan Pengujian',
    ]);
});

test('operator dapat menambahkan district', function () {
    $city = districtApiCity();

    $this->actingAs(districtApiUser('operator'), 'api');

    $this->postJson('/api/districts', [
        'city_id' => $city->id,
        'code' => 'TESTDIST02',
        'name' => 'Kecamatan Operator',
    ])->assertCreated();

    $this->assertDatabaseHas('districts', [
        'code' => 'TESTDIST02',
    ]);
});

test('user biasa tidak dapat menambahkan district', function () {
    $city = districtApiCity();

    $this->actingAs(districtApiUser('user'), 'api');

    $this->postJson('/api/districts', [
        'city_id' => $city->id,
        'code' => 'TESTDIST03',
        'name' => 'Kecamatan Ditolak',
    ])->assertForbidden();

    $this->assertDatabaseMissing('districts', [
        'code' => 'TESTDIST03',
    ]);
});

test('operator dapat memperbarui district', function () {
    $city = districtApiCity();

    $district = District::create([
        'city_id' => $city->id,
        'code' => 'TESTDIST04',
        'name' => 'Nama Kecamatan Lama',
    ]);

    $this->actingAs(districtApiUser('operator'), 'api');

    $this->putJson('/api/districts/'.$district->id, [
        'city_id' => $city->id,
        'code' => 'TESTDIST04',
        'name' => 'Nama Kecamatan Baru',
    ])->assertOk();

    $this->assertDatabaseHas('districts', [
        'id' => $district->id,
        'name' => 'Nama Kecamatan Baru',
    ]);
});

test('admin dapat menghapus district', function () {
    $city = districtApiCity();

    $district = District::create([
        'city_id' => $city->id,
        'code' => 'TESTDIST05',
        'name' => 'Kecamatan Siap Dihapus',
    ]);

    $this->actingAs(districtApiUser('admin'), 'api');

    $logPath = $this->captureLog('audit');

    $this->deleteJson('/api/districts/'.$district->id)
        ->assertNoContent();

    $this->assertSoftDeleted('districts', [
        'id' => $district->id,
    ]);

    $messages = collect($this->logLines($logPath))->pluck('message');

    expect($messages)->toContain('district.deleted');
});

test('district tidak ditemukan menghasilkan status 404', function () {
    $this->actingAs(districtApiUser('admin'), 'api')
        ->getJson('/api/districts/99999')
        ->assertNotFound();
});

test('penambahan district ditolak jika data tidak lengkap', function () {
    $city = districtApiCity();

    $this->actingAs(districtApiUser('admin'), 'api');

    $this->postJson('/api/districts', [
        'city_id' => $city->id,
        'code' => 'TESTDIST07',
    ])->assertUnprocessable()
      ->assertJsonValidationErrors(['name']);
});
