<?php

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function cityApiUser(string $role): User
{
    $user = User::factory()->create();

    $user->forceFill(['role' => $role])->save();

    return $user;
}

function cityApiProvince(): Province
{
    return Province::create([
        'code' => 'TESTPROV',
        'name' => 'Provinsi Pengujian',
    ]);
}

test('pengguna belum login tidak dapat melihat daftar city', function () {
    $this->getJson('/api/cities')->assertUnauthorized();
});

test('user yang login dapat melihat daftar city', function () {
    $this->actingAs(cityApiUser('user'), 'api')
        ->getJson('/api/cities')
        ->assertOk();
});

test('admin dapat menambahkan city', function () {
    $province = cityApiProvince();

    $this->actingAs(cityApiUser('admin'), 'api');

    $this->postJson('/api/cities', [
        'province_id' => $province->id,
        'code' => 'TESTCITY01',
        'name' => 'Kota Pengujian',
    ])->assertCreated();

    $this->assertDatabaseHas('cities', [
        'code' => 'TESTCITY01',
        'name' => 'Kota Pengujian',
    ]);
});

test('operator dapat menambahkan city', function () {
    $province = cityApiProvince();

    $this->actingAs(cityApiUser('operator'), 'api');

    $this->postJson('/api/cities', [
        'province_id' => $province->id,
        'code' => 'TESTCITY02',
        'name' => 'Kota Pengujian Operator',
    ])->assertCreated();

    $this->assertDatabaseHas('cities', [
        'code' => 'TESTCITY02',
    ]);
});

test('user biasa tidak dapat menambahkan city', function () {
    $province = cityApiProvince();

    $this->actingAs(cityApiUser('user'), 'api');

    $this->postJson('/api/cities', [
        'province_id' => $province->id,
        'code' => 'TESTCITY03',
        'name' => 'Kota Ditolak',
    ])->assertForbidden();

    $this->assertDatabaseMissing('cities', [
        'code' => 'TESTCITY03',
    ]);
});

test('operator dapat memperbarui city', function () {
    $province = cityApiProvince();

    $city = City::create([
        'province_id' => $province->id,
        'code' => 'TESTCITY04',
        'name' => 'Nama Kota Lama',
    ]);

    $this->actingAs(cityApiUser('operator'), 'api');

    $this->putJson('/api/cities/'.$city->id, [
        'province_id' => $province->id,
        'code' => 'TESTCITY04',
        'name' => 'Nama Kota Baru',
    ])->assertOk();

    $this->assertDatabaseHas('cities', [
        'id' => $city->id,
        'name' => 'Nama Kota Baru',
    ]);
});

test('city tidak dapat dihapus jika masih memiliki district', function () {
    $province = cityApiProvince();

    $city = City::create([
        'province_id' => $province->id,
        'code' => 'TESTCITY05',
        'name' => 'Kota Memiliki District',
    ]);

    District::create([
        'city_id' => $city->id,
        'code' => 'TESTDIST05',
        'name' => 'Kecamatan Pengujian',
    ]);

    $this->actingAs(cityApiUser('admin'), 'api');

    $logPath = $this->captureLog('audit');

    $this->deleteJson('/api/cities/'.$city->id)->assertStatus(409);

    $this->assertDatabaseHas('cities', [
        'id' => $city->id,
        'deleted_at' => null,
    ]);

    $messages = collect($this->logLines($logPath))->pluck('message');

    expect($messages)->not->toContain('city.deleted');
});

test('city dapat dihapus jika tidak memiliki district', function () {
    $province = cityApiProvince();

    $city = City::create([
        'province_id' => $province->id,
        'code' => 'TESTCITY06',
        'name' => 'Kota Siap Dihapus',
    ]);

    $this->actingAs(cityApiUser('admin'), 'api');

    $logPath = $this->captureLog('audit');

    $this->deleteJson('/api/cities/'.$city->id)->assertNoContent();

    $this->assertSoftDeleted('cities', [
        'id' => $city->id,
    ]);

    $messages = collect($this->logLines($logPath))->pluck('message');

    expect($messages)->toContain('city.deleted');
});

test('penambahan city ditolak jika data tidak lengkap', function () {
    $province = cityApiProvince();

    $this->actingAs(cityApiUser('admin'), 'api');

    $this->postJson('/api/cities', [
        'province_id' => $province->id,
        'code' => 'TESTCITY07',
    ])->assertUnprocessable()
      ->assertJsonValidationErrors(['name']);
});
