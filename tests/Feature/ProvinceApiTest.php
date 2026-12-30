<?php

use App\Models\User;
use App\Models\Province;
use App\Models\City;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function provinceApiUser(string $role): User
{
    $user = User::factory()->create();

    $user->forceFill([
        'role' => $role,
    ])->save();

    return $user;
}

function provinceApiData(array $override = []): array
{
    return array_merge([
        'code' => 'TESTPROV',
        'name' => 'Provinsi Pengujian',
    ], $override);
}

test('user yang login dapat melihat daftar province', function () {
    $user = provinceApiUser('user');

    Province::create(provinceApiData());

    $response = $this->actingAs($user, 'api')
        ->getJson('/api/provinces');

    $response->assertOk()
        ->assertJsonPath('data.0.code', 'TESTPROV');
});

test('user yang login dapat melihat detail province', function () {
    $user = provinceApiUser('user');

    $province = Province::create(provinceApiData());

    $response = $this->actingAs($user, 'api')
        ->getJson('/api/provinces/' . $province->id);

    $response->assertOk()
        ->assertJsonPath('data.code', 'TESTPROV')
        ->assertJsonPath('data.name', 'Provinsi Pengujian');
});

test('admin dapat menambahkan province', function () {
    $admin = provinceApiUser('admin');

    $response = $this->actingAs($admin, 'api')
        ->postJson('/api/provinces', provinceApiData());

    $response->assertCreated();

    $this->assertDatabaseHas('provinces', [
        'code' => 'TESTPROV',
        'name' => 'Provinsi Pengujian',
    ]);
});

test('admin dapat memperbarui province', function () {
    $admin = provinceApiUser('admin');

    $province = Province::create(provinceApiData());

    $response = $this->actingAs($admin, 'api')
        ->putJson('/api/provinces/' . $province->id, [
            'code' => 'TESTPROV2',
            'name' => 'Provinsi Pengujian Update',
        ]);

    $response->assertOk();

    $this->assertDatabaseHas('provinces', [
        'id' => $province->id,
        'code' => 'TESTPROV2',
        'name' => 'Provinsi Pengujian Update',
    ]);
});

test('user biasa tidak dapat menambahkan atau memperbarui province', function () {
    $user = provinceApiUser('user');

    $province = Province::create(provinceApiData());

    $createResponse = $this->actingAs($user, 'api')
        ->postJson('/api/provinces', [
            'code' => 'TESTPROV2',
            'name' => 'Province Ditolak',
        ]);

    $createResponse->assertForbidden();

    $updateResponse = $this->actingAs($user, 'api')
        ->putJson('/api/provinces/' . $province->id, [
            'code' => 'TESTPROV3',
            'name' => 'Update Ditolak',
        ]);

    $updateResponse->assertForbidden();

    $this->assertDatabaseHas('provinces', [
        'id' => $province->id,
        'code' => 'TESTPROV',
        'name' => 'Provinsi Pengujian',
    ]);
});

test('province tidak dapat dihapus jika masih memiliki city', function () {
    $admin = provinceApiUser('admin');

    $province = Province::create(provinceApiData());

    City::create([
        'province_id' => $province->id,
        'code' => 'TESTCITY',
        'name' => 'Kota Pengujian',
    ]);

    $response = $this->actingAs($admin, 'api')
        ->deleteJson('/api/provinces/' . $province->id);

    $response->assertStatus(409);

    $this->assertDatabaseHas('provinces', [
        'id' => $province->id,
        'deleted_at' => null,
    ]);
});

test('province dapat dihapus jika tidak memiliki city', function () {
    $admin = provinceApiUser('admin');

    $province = Province::create(provinceApiData());

    $response = $this->actingAs($admin, 'api')
        ->deleteJson('/api/provinces/' . $province->id);

    $response->assertNoContent();

    $this->assertSoftDeleted('provinces', [
        'id' => $province->id,
    ]);
});
