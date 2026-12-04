<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class CmsSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([EmailTemplateSeeder::class, ModuleSeeder::class]);
    }
}
