<?php

namespace Database\Seeders;

use App\Models\Agency;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $adminEmail = (string) env('ADMIN_EMAIL', '');
        $adminPassword = (string) env('ADMIN_PASSWORD', '');
        $adminName = (string) env('ADMIN_NAME', 'Admin');

        if ($adminEmail !== '' && $adminPassword !== '') {
            $agency = Agency::firstOrCreate(
                ['name' => $adminName . ' Agency'],
                ['status' => 'active']
            );

            User::updateOrCreate(
                ['email' => $adminEmail],
                [
                    'agency_id' => $agency->id,
                    'name' => $adminName,
                    'password' => Hash::make($adminPassword),
                    'email_verified_at' => now(),
                ]
            );

            return;
        }

        if (app()->environment(['local', 'testing'])) {
            $agency = Agency::firstOrCreate(
                ['name' => 'Local Admin Agency'],
                ['status' => 'active']
            );

            User::factory()->create([
                'agency_id' => $agency->id,
                'name' => 'Local Admin',
                'email' => 'test@example.com',
                'email_verified_at' => now(),
            ]);
        }
    }
}
