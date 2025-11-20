<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MoodSeeder extends Seeder
{
    public function run(): void
    {
        $moods = [
            ['name' => 'Senang', 'color_code' => '#FFD54F', 'icon_name' => 'happy'],
            ['name' => 'Sedih', 'color_code' => '#64B5F6', 'icon_name' => 'sad'],
            ['name' => 'Marah', 'color_code' => '#E57373', 'icon_name' => 'angry'],
            ['name' => 'Cemas', 'color_code' => '#A1887F', 'icon_name' => 'anxious'],
            ['name' => 'Biasa', 'color_code' => '#E0E0E0', 'icon_name' => 'neutral'],
            ['name' => 'Semangat', 'color_code' => '#81C784', 'icon_name' => 'excited'],
        ];

        DB::table('moods')->insert($moods);
    }
}