<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin',
                'password' => Hash::make('admin123'),
            ]
        )->forceFill(['role' => 'admin'])->save();

        User::updateOrCreate(
            ['email' => 'operator@example.com'],
            [
                'name' => 'Operator',
                'password' => Hash::make('operator123'),
            ]
        )->forceFill(['role' => 'operator'])->save();

        User::updateOrCreate(
            ['email' => 'user@example.com'],
            [
                'name' => 'Mahasiswa',
                'password' => Hash::make('user123'),
            ]
        )->forceFill(['role' => 'user'])->save();
    }
}
