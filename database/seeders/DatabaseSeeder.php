<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(LamInfokomSeeder::class);

        $this->call(NarasiTemplateSeeder::class);

        $this->call(SarjanaLamInfokomSeeder::class);

        $this->call(TestingProjectsSeeder::class);

        $this->call(DemoIndicatorEvidenceSeeder::class);
    }
}
