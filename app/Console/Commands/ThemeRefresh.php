<?php

namespace App\Console\Commands;

use App\Cms\ThemeInstaller;
use App\Cms\ThemeRegistry;
use App\Models\PageDraft;
use App\Models\PageSection;
use Illuminate\Console\Command;

/**
 * Developer tool for the theme pipeline: after re-running the converter on a theme, reset that theme's stored
 * section layouts to the new original content. Other themes and all module content are untouched.
 */
class ThemeRefresh extends Command
{
    protected $signature = 'cms:theme-refresh {slug : Theme folder name} {--force : Skip the confirmation}';

    protected $description = "Reset one theme's page layouts to its (re)converted original content";

    public function handle(ThemeRegistry $themes, ThemeInstaller $installer): int
    {
        $slug = $this->argument('slug');
        if (!$themes->exists($slug)) {
            $this->error("Theme [$slug] not found in resources/themes.");
            return self::FAILURE;
        }
        if (!$this->option('force') && !$this->confirm("Replace every page layout of theme [$slug] (including edits made in the admin)?")) {
            return self::SUCCESS;
        }
        $n = PageSection::where('theme', $slug)->delete();
        PageDraft::where('theme', $slug)->delete();
        $installer->install($slug, false);
        $this->info("Theme [$slug] refreshed ($n old sections replaced).");
        return self::SUCCESS;
    }
}
