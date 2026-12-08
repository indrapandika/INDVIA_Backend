<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'root',
            'password' => 'root',
            'email' => 'root@ems.com',
            'role_id' => 1,
        ]);

        $organizers = [
            ['BEM FE', 'bemfe@ems.com'],
            ['BEM FTK', 'bemftk@ems.com'],
            ['HMJ Teknik Informatika', 'hmjti@ems.com'],
            ['HMJ Bahasa Asing', 'hmjba@ems.com'],
            ['UKM Komputer', 'ukmkomputer@ems.com'],
        ];

        foreach ($organizers as [$name, $email]) {
            User::factory()->create([
                'name' => $name,
                'password' => 'organizer123',
                'email' => $email,
                'role_id' => 2,
            ]);
        }

        $participants = [
            'Karmila',
            'Arya',
            'Putri',
            'Komang',
            'Dewa',
            'Ayu',
            'Kadek',
            'Putu',
            'Wayan',
            'Gede',
            'Dian',
            'Riski',
            'Andika',
            'Ananda',
            'Citra',
            'Rani',
            'Yoga',
            'Anin',
            'Bambang',
            'Bayu',
        ];

        foreach ($participants as $name) {
            User::factory()->create([
                'name' => $name,
                'password' => 'participant123',
                'email' => strtolower($name) . '@ems.com',
                'role_id' => 3,
            ]);
        }

        $checkers = [
            'Checker BEM FTK A',
            'Checker BEM FTK B',
            'Checker BEM FTK C',
            'Checker HMJTI A',
            'Checker HMJTI B',
            'Checker HMJTI C',
            'Checker UKM Komputer A',
            'Checker UKM Komputer B',
        ];

        foreach ($checkers as $index => $name) {
            User::factory()->create([
                'name' => $name,
                'password' => 'checker123',
                'email' => 'checker' . ($index + 1) . '@ems.com',
                'role_id' => 4,
            ]);
        }
    }
}
