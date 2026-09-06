<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (
            ! app()->environment([
                'local',
                'development',
            ])
        ) {
            return;
        }

        $this->call(DemoSeeder::class);
    }
}
