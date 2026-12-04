<?php

namespace App\Support\Media;

use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Image\Image;

/**
 * Upload handling for the media library. Files are type-checked by content (not extension), SVGs are sanitised,
 * raster images are re-encoded (removes metadata and any payload) and resized to a sensible maximum.
 */
class MediaLibrary
{
    public const MAX_KB = 10240;
    public const ALLOWED = [
        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'image/svg+xml' => 'svg',
        'application/pdf' => 'pdf', 'video/mp4' => 'mp4',
    ];

    public static function store(UploadedFile $file, ?int $userId = null, string $folder = 'uploads'): Media
    {
        $mime = $file->getMimeType();
        if ($mime === 'text/xml' || $mime === 'text/plain' || $mime === 'image/svg') {
            $head = strtolower((string) file_get_contents($file->getRealPath(), false, null, 0, 2000));
            if (str_contains($head, '<svg')) {
                $mime = 'image/svg+xml';
            }
        }
        if (!isset(self::ALLOWED[$mime])) {
            throw new \InvalidArgumentException('This file type is not allowed.');
        }
        $ext = self::ALLOWED[$mime];
        $base = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'file';
        $name = Str::limit($base, 60, '') . '-' . Str::lower(Str::random(6)) . '.' . $ext;
        $path = 'media/' . trim($folder, '/') . '/' . $name;
        $disk = Storage::disk('public');

        if ($mime === 'image/svg+xml') {
            $disk->put($path, self::sanitizeSvg(file_get_contents($file->getRealPath())));
        } else {
            $disk->putFileAs(dirname($path), $file, basename($path));
            if (in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                try {
                    $img = Image::load($disk->path($path));
                    if ($img->getWidth() > 2560) {
                        $img->width(2560);
                    }
                    $img->quality(86)->save();
                } catch (\Throwable $e) {
                    $disk->delete($path);
                    throw new \InvalidArgumentException('The image could not be processed.');
                }
            }
        }
        $abs = $disk->path($path);
        [$w, $h] = in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true) ? (@getimagesize($abs) ?: [null, null]) : [null, null];
        return Media::create([
            'disk' => 'public', 'path' => $path, 'filename' => $name, 'folder' => trim($folder, '/'), 'mime' => $mime,
            'size' => filesize($abs), 'width' => $w, 'height' => $h, 'hash' => hash_file('sha256', $abs),
            'title' => Str::headline($base), 'uploaded_by' => $userId,
        ]);
    }

    public static function sanitizeSvg(string $svg): string
    {
        $svg = preg_replace('/<\?xml.*?\?>|<!DOCTYPE.*?>|<!ENTITY.*?>/is', '', $svg);
        $svg = preg_replace('#<(script|foreignObject|iframe|object|embed|use)[^>]*>.*?</\1>#is', '', $svg);
        $svg = preg_replace('#<(script|foreignObject|iframe|object|embed)[^>]*/?>#is', '', $svg);
        $svg = preg_replace('/\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $svg);
        $svg = preg_replace('/(href|xlink:href)\s*=\s*("|\')\s*(javascript|data):[^"\']*\2/i', '', $svg);
        return trim($svg);
    }

    /** Where a media file is used (pages, header/footer, drafts, articles, content blocks, settings). */
    public static function usages(Media $m): array
    {
        $url = $m->url();
        $needle = str_replace('/', '\\/', $url); // JSON-escaped form
        $like = fn ($q, $col) => $q->where(fn ($w) => $w->where($col, 'like', '%' . $url . '%')->orWhere($col, 'like', '%' . $needle . '%'));
        $out = [];
        foreach (DB::table('page_sections')->leftJoin('pages', 'pages.id', '=', 'page_sections.page_id')
                     ->where(fn ($q) => $like($q, 'page_sections.content'))->get(['page_sections.theme', 'page_sections.area', 'pages.title']) as $r) {
            $out[] = ($r->title ?? ucfirst($r->area)) . ' (' . $r->theme . ')';
        }
        foreach (DB::table('page_drafts')->where(fn ($q) => $like($q, 'sections'))->get(['scope', 'theme']) as $r) {
            $out[] = 'Unpublished draft: ' . $r->scope . ' (' . $r->theme . ')';
        }
        foreach (DB::table('posts')->where(fn ($q) => $q->where('cover_image', $url)->orWhere('author_photo', $url)->orWhere('og_image', $url)
                     ->orWhere('body', 'like', '%' . $url . '%'))->pluck('title') as $t) {
            $out[] = 'Article: ' . $t;
        }
        foreach (['services' => ['image', 'Service'], 'case_studies' => ['image', 'Case study'], 'team_members' => ['photo', 'Team'],
                     'testimonials' => ['photo', 'Testimonial'], 'clients' => ['logo', 'Client'], 'offices' => ['image', 'Office']] as $t => [$col, $label]) {
            foreach (DB::table($t)->where($col, $url)->get() as $r) {
                $out[] = $label . ': ' . ($r->title ?? $r->name ?? $r->author ?? $r->city ?? '#' . $r->id);
            }
        }
        foreach (DB::table('settings')->where(fn ($q) => $like($q, 'value'))->pluck('key') as $k) {
            $out[] = 'Setting: ' . $k;
        }
        foreach (DB::table('pages')->where('og_image', $url)->pluck('title') as $t) {
            $out[] = 'Page social image: ' . $t;
        }
        return array_values(array_unique($out));
    }
}
