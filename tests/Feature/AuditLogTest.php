<?php

use App\Models\City;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function auditApiUser(string $role): User
{
    $user = User::factory()->create();

    $user->forceFill(['role' => $role])->save();

    return $user;
}

function auditApiProvince(): Province
{
    return Province::create([
        'code' => 'AUDITPROV',
        'name' => 'Provinsi Pengujian Audit',
    ]);
}

test('city created menghasilkan audit log dengan context yang benar', function () {
    $user = auditApiUser('admin');
    $province = auditApiProvince();

    $this->actingAs($user, 'api');

    $logPath = $this->captureLog('audit');

    $response = $this->postJson('/api/cities', [
        'province_id' => $province->id,
        'code' => 'AUDITCITY',
        'name' => 'Kota Pengujian Audit',
    ]);

    $response->assertCreated();

    $logs = $this->logLines($logPath);

    expect($logs)->toHaveCount(1)
        ->and($logs[0]['message'])->toBe('city.created')
        ->and($logs[0]['context']['user_id'])->toBe($user->id)
        ->and($logs[0]['context']['changes']['code'])->toBe([
            'old' => null,
            'new' => 'AUDITCITY',
        ])
        ->and($logs[0]['context']['changes']['name'])->toBe([
            'old' => null,
            'new' => 'Kota Pengujian Audit',
        ]);
});

test('city updated hanya mencatat kolom yang berubah', function () {
    $user = auditApiUser('admin');
    $province = auditApiProvince();

    $city = City::create([
        'province_id' => $province->id,
        'code' => 'AUDITCITY2',
        'name' => 'Nama Kota Lama',
    ]);

    $this->actingAs($user, 'api');

    $logPath = $this->captureLog('audit');

    $response = $this->putJson('/api/cities/'.$city->id, [
        'province_id' => $province->id,
        'code' => 'AUDITCITY2',
        'name' => 'Nama Kota Baru',
    ]);

    $response->assertOk();

    $logs = $this->logLines($logPath);

    expect($logs)->toHaveCount(1)
        ->and($logs[0]['message'])->toBe('city.updated')
        ->and($logs[0]['context']['changes'])->toHaveKey('name')
        ->and($logs[0]['context']['changes'])->not->toHaveKey('code')
        ->and($logs[0]['context']['changes']['name'])->toBe([
            'old' => 'Nama Kota Lama',
            'new' => 'Nama Kota Baru',
        ]);
});

test('permintaan yang ditolak tidak menghasilkan audit log', function () {
    $user = auditApiUser('user');
    $province = auditApiProvince();

    $this->actingAs($user, 'api');

    $logPath = $this->captureLog('audit');

    $response = $this->postJson('/api/cities', [
        'province_id' => $province->id,
        'code' => 'AUDITREJECT',
        'name' => 'Kota Ditolak',
    ]);

    $response->assertForbidden();

    expect($this->logLines($logPath))->toBe([]);

    $this->assertDatabaseMissing('cities', [
        'code' => 'AUDITREJECT',
    ]);
});

test('city deleted menghasilkan audit log', function () {
    $user = auditApiUser('admin');
    $province = auditApiProvince();

    $city = City::create([
        'province_id' => $province->id,
        'code' => 'AUDITCITY4',
        'name' => 'Kota Akan Dihapus',
    ]);

    $this->actingAs($user, 'api');

    $logPath = $this->captureLog('audit');

    $response = $this->deleteJson('/api/cities/'.$city->id);

    $response->assertNoContent();

    $logs = $this->logLines($logPath);

    expect($logs)->toHaveCount(1)
        ->and($logs[0]['message'])->toBe('city.deleted')
        ->and($logs[0]['context']['user_id'])->toBe($user->id)
        ->and($logs[0]['context']['changes']['name'])->toBe([
            'old' => 'Kota Akan Dihapus',
            'new' => null,
        ]);
});
