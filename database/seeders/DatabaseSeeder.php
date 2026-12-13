<?php

namespace Database\Seeders;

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
        // User::factory(10)->create();

        User::updateOrCreate(
            ['email' => 'admin1@gmail.com'],
            [
                'name' => 'Admin Tester',
                'role' => 'admin',
                'password' => Hash::make('admin1password'),
            ]
        );

        $demoMembers = [
            ['name' => 'Mia Santos', 'email' => 'mia.santos@example.com'],
            ['name' => 'Ethan Cruz', 'email' => 'ethan.cruz@example.com'],
            ['name' => 'Sofia Reyes', 'email' => 'sofia.reyes@example.com'],
            ['name' => 'Noah Garcia', 'email' => 'noah.garcia@example.com'],
            ['name' => 'Ava Flores', 'email' => 'ava.flores@example.com'],
            ['name' => 'Lucas Mendoza', 'email' => 'lucas.mendoza@example.com'],
            ['name' => 'Isabella Torres', 'email' => 'isabella.torres@example.com'],
            ['name' => 'Liam Ramos', 'email' => 'liam.ramos@example.com'],
        ];
        foreach ($demoMembers as $member) {
            User::updateOrCreate(
                ['email' => $member['email']],
                [
                    'name' => $member['name'],
                    'role' => 'user',
                    'password' => Hash::make('password'),
                ],
            );
        }
        User::updateOrCreate(
            ['email' => 'user@example.com'],
            [
                'name' => 'User Tester',
                'role' => 'user',
                'password' => Hash::make('password'),
            ]
        );

        $this->call([CategorySeeder::class, BookSeeder::class]);
    }
}
