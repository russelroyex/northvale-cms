<?php

namespace App\Console\Commands;

use App\Cms\ThemeRegistry;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Copies the themes' original images into the media library folder (storage/app/public/media) when they are missing.
 * Needed after installing from database/seed.sql instead of cms:install (the SQL holds the media records, not files).
 *
 *   php artisan cms:media-sync
 */
class CmsMediaSync extends Command
{
    protected $signature = 'cms:media-sync';

    protected $description = 'Copy the themes\' original images into storage/app/public/media';

    public function handle(ThemeRegistry $themes): int
    {
        $copied = 0;
        foreach (array_keys($themes->available()) as $slug) {
            $dir = $themes->basePath($slug) . '/media/images';
            if (!is_dir($dir)) {
                continue;
            }
            foreach (File::allFiles($dir) as $file) {
                $path = 'media/' . str_replace('\\', '/', $file->getRelativePathname());
                if (!Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->put($path, File::get($file->getPathname()));
                    $copied++;
                }
            }
        }
        if (!is_link(public_path('storage')) && !is_dir(public_path('storage'))) {
            $this->call('storage:link');
        }
        $this->info("{$copied} images copied.");
        return self::SUCCESS;
    }
}
