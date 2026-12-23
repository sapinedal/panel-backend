<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@panel.local'],
            [
                'name' => 'Administrador Principal',
                'password' => Hash::make('AdminSegur0!2026'),
            ]
        );
    }
}
