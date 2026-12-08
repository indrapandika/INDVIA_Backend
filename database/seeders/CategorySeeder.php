<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('categories')->insert([
            ['category_name' => 'Musik'],
            ['category_name' => 'Kuliner'],
            ['category_name' => 'Sosial'],
            ['category_name' => 'Seminar'],
            ['category_name' => 'Organisasi'],
            ['category_name' => 'Pendidikan'],
            ['category_name' => 'Olahraga']
        ]);
    }
}
