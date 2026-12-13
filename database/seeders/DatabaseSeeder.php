<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CategorySeeder::class,
            LindungCategorySeeder::class,
            ChecklistSeeder::class,
            SiteTemplateSeeder::class,
            DemoSeeder::class,
        ]);
    }
}
