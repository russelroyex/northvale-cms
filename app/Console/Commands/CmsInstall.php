<?php

namespace App\Console\Commands;

use App\Cms\ThemeInstaller;
use App\Cms\ThemeRegistry;
use App\Models\User;
use Database\Seeders\CmsSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class CmsInstall extends Command
{
    protected $signature = 'cms:install {--theme= : Theme to activate} {--email= : Administrator email} {--password= : Administrator password}
        {--name=Administrator : Administrator name} {--all-themes : Install every theme found in resources/themes}';

    protected $description = 'Set up the CMS: storage link, themes, original content, email templates and the first administrator';

    public function handle(ThemeInstaller $installer, ThemeRegistry $themes): int
    {
        if (!is_link(public_path('storage'))) {
            Artisan::call('storage:link');
        }
        $this->info('Seeding settings, email templates and content modules…');
        (new CmsSeeder())->setContainer($this->laravel)->setCommand($this)->run();

        $active = $this->option('theme') ?: config('cms.default_theme');
        $list = $this->option('all-themes') ? array_keys($themes->available()) : [$active];
        if (!in_array($active, $list, true)) {
            $list[] = $active;
        }
        foreach ($list as $slug) {
            $this->line("Installing theme <comment>$slug</comment>");
            $installer->install($slug, $slug === $active);
        }

        // legal pages keep their policy text as editable page text (needs the pages created above)
        app(\App\Cms\ModuleImporter::class)->importLegal($active, $themes->seed($active));
        if (is_file(database_path('translations/ar.json'))) {
            $this->line('Importing Arabic translations…');
            $this->call('cms:translations');
        }

        if (!User::where('role', 'admin')->exists()) {
            $email = $this->option('email') ?: $this->ask('Administrator email', 'admin@northvale.co');
            $password = $this->option('password') ?: \App\Support\Passwords::generate();
            User::create(['name' => $this->option('name'), 'email' => $email, 'password' => $password, 'role' => 'admin', 'is_active' => true]);
            $this->info("Administrator created: $email");
            if (!$this->option('password')) {
                $this->warn("Generated password: $password  (change it under Settings → Account)");
            }
        }
        $this->info('Done. Admin panel: ' . url('/' . cms_admin_path()));
        return self::SUCCESS;
    }
}
