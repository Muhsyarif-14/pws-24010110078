<?php

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function restoreApiUser(string $role): User
{
    $user = User::factory()->create();

    $user->forceFill(['role' => $role])->save();

    return $user;
}

function restoreApiProvince(): Province
{
    return Province::create([
        'code' => 'RESTPROV',
        'name' => 'Provinsi Pengujian Restore',
    ]);
}

function restoreApiCity(Province $province): City
{
    return City::create([
        'province_id' => $province->id,
        'code' => 'RESTCITY',
        'name' => 'Kota Pengujian Restore',
    ]);
}

function restoreApiDistrict(City $city): District
{
    return District::create([
        'city_id' => $city->id,
        'code' => 'RESTDIST',
        'name' => 'Kecamatan Pengujian Restore',
    ]);
}

test('admin dapat melakukan restore city', function () {
    $province = restoreApiProvince();
    $city = restoreApiCity($province);
    $city->delete();

    $this->actingAs(restoreApiUser('admin'), 'api');

    $logPath = $this->captureLog('audit');

    $this->postJson('/api/cities/'.$city->id.'/restore')
        ->assertOk()
        ->assertJsonPath('data.id', $city->id)
        ->assertJsonPath('data.deleted_at', null);

    $this->assertDatabaseHas('cities', [
        'id' => $city->id,
        'deleted_at' => null,
    ]);

    $messages = collect($this->logLines($logPath))->pluck('message');

    expect($messages->all())->toBe(['city.restored']);
});

test('admin dapat melakukan restore district', function () {
    $province = restoreApiProvince();
    $city = restoreApiCity($province);
    $district = restoreApiDistrict($city);
    $district->delete();

    $this->actingAs(restoreApiUser('admin'), 'api');

    $logPath = $this->captureLog('audit');

    $this->postJson('/api/districts/'.$district->id.'/restore')
        ->assertOk()
        ->assertJsonPath('data.id', $district->id)
        ->assertJsonPath('data.deleted_at', null);

    $this->assertDatabaseHas('districts', [
        'id' => $district->id,
        'deleted_at' => null,
    ]);

    $messages = collect($this->logLines($logPath))->pluck('message');

    expect($messages->all())->toBe(['district.restored']);
});

test('operator tidak dapat melakukan restore city', function () {
    $province = restoreApiProvince();
    $city = restoreApiCity($province);
    $city->delete();

    $this->actingAs(restoreApiUser('operator'), 'api');

    $this->postJson('/api/cities/'.$city->id.'/restore')
        ->assertForbidden();

    $this->assertSoftDeleted('cities', [
        'id' => $city->id,
    ]);
});

test('user biasa tidak dapat melakukan restore district', function () {
    $province = restoreApiProvince();
    $city = restoreApiCity($province);
    $district = restoreApiDistrict($city);
    $district->delete();

    $this->actingAs(restoreApiUser('user'), 'api');

    $this->postJson('/api/districts/'.$district->id.'/restore')
        ->assertForbidden();

    $this->assertSoftDeleted('districts', [
        'id' => $district->id,
    ]);
});

test('restore city ditolak jika province induk masih terhapus', function () {
    $province = restoreApiProvince();
    $city = restoreApiCity($province);

    $city->delete();
    $province->delete();

    $this->actingAs(restoreApiUser('admin'), 'api');

    $this->postJson('/api/cities/'.$city->id.'/restore')
        ->assertStatus(409)
        ->assertJsonPath('message', 'Province is deleted.');

    $this->assertSoftDeleted('cities', [
        'id' => $city->id,
    ]);
});

test('restore district ditolak jika city induk masih terhapus', function () {
    $province = restoreApiProvince();
    $city = restoreApiCity($province);
    $district = restoreApiDistrict($city);

    $district->delete();
    $city->delete();

    $this->actingAs(restoreApiUser('admin'), 'api');

    $this->postJson('/api/districts/'.$district->id.'/restore')
        ->assertStatus(409)
        ->assertJsonPath('message', 'City is deleted.');

    $this->assertSoftDeleted('districts', [
        'id' => $district->id,
    ]);
});

test('restore city yang tidak ditemukan menghasilkan status 404', function () {
    $this->actingAs(restoreApiUser('admin'), 'api');

    $this->postJson('/api/cities/99999/restore')
        ->assertNotFound();
});

test('restore district yang tidak ditemukan menghasilkan status 404', function () {
    $this->actingAs(restoreApiUser('admin'), 'api');

    $this->postJson('/api/districts/99999/restore')
        ->assertNotFound();
});
