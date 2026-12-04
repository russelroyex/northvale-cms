<?php

namespace Database\Seeders;

use App\Cms\ModuleImporter;
use Illuminate\Database\Seeder;

/** Creates Blog, Services, Team, Testimonials, Clients, Offices, Stats, Process and FAQ records from the default theme's original content. */
class ModuleSeeder extends Seeder
{
    public function run(): void
    {
        $created = app(ModuleImporter::class)->import(config('cms.default_theme'));
        foreach ($created as $module => $items) {
            $this->command?->line("  $module: " . count($items));
        }
    }
}
