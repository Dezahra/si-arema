<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@bps.go.id'],
            [
                'name' => 'Administrator BPS',
                'role' => 'Administrator',
                'is_active' => true,
                'password' => bcrypt('password'),
                'email_verified_at' => now(),
            ]
        );

        // $this->call(ArchiveBoxSeeder::class); // Aktifkan hanya jika ingin men-generate data dummy sampel
    }
}
