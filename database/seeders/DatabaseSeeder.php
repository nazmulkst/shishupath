<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            CurriculumSeeder::class,
            Class4MathChaptersSeeder::class,
            Class4EnglishUnitsSeeder::class,
            Class4GrammarUnitsSeeder::class,
            SampleMultiplicationChapterSeeder::class,
        ]);
    }
}
