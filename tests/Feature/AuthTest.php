<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function authTestUser(): User
{
    return User::factory()->create([
        'email' => 'authtest@example.com',
        'password' => Hash::make('password123'),
    ]);
}

test('user dapat login dan memperoleh token JWT', function () {
    authTestUser();

    $response = $this->postJson('/api/auth/login', [
        'email' => 'authtest@example.com',
        'password' => 'password123',
    ]);

    $response
        ->assertOk()
        ->assertJsonStructure([
            'access_token',
            'token_type',
            'expires_in',
        ])
        ->assertJson([
            'token_type' => 'bearer',
        ]);
});

test('login ditolak jika email atau password salah', function () {
    authTestUser();

    $response = $this->postJson('/api/auth/login', [
        'email' => 'authtest@example.com',
        'password' => 'password-salah',
    ]);

    $response
        ->assertUnauthorized()
        ->assertJson([
            'message' => 'Invalid credentials.',
        ]);
});

test('user yang login dapat melihat profil sendiri', function () {
    authTestUser();

    $login = $this->postJson('/api/auth/login', [
        'email' => 'authtest@example.com',
        'password' => 'password123',
    ]);

    $token = $login->json('access_token');

    $response = $this->withToken($token)
        ->getJson('/api/auth/me');

    $response->assertOk();
});

test('user dapat logout dan token diakhiri', function () {
    authTestUser();

    $login = $this->postJson('/api/auth/login', [
        'email' => 'authtest@example.com',
        'password' => 'password123',
    ]);

    $token = $login->json('access_token');

    $response = $this->withToken($token)
        ->postJson('/api/auth/logout');

    $response->assertNoContent();
});
