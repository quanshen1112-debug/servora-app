<?php

namespace Database\Seeders;

use App\Models\Skill;
use Illuminate\Database\Seeder;

class SkillSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'Water pipe repair',
            'Air conditioner repair',
            'House cleaning',
            'Tidying & organizing',
            'Electrical repair',
            'Drain unclogging',
            'Furniture assembly',
            'Painting',
        ] as $name) {
            Skill::firstOrCreate(['name' => $name]);
        }
    }
}
