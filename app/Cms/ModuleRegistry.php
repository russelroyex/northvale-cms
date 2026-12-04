<?php

namespace App\Cms;

use App\Models\CaseStudy;
use App\Models\Client;
use App\Models\Office;
use App\Models\ProcessStep;
use App\Models\Service;
use App\Models\Stat;
use App\Models\TeamMember;
use App\Models\Testimonial;

/**
 * Content blocks shared by every theme. Each definition drives the admin list and form.
 * Field types: text, textarea, richtext, image, url, email, tel, number, toggle, list (one item per line), svg.
 */
class ModuleRegistry
{
    public static function all(): array
    {
        return [
            'services' => [
                'label' => 'Services', 'singular' => 'service', 'model' => Service::class, 'icon' => 'briefcase',
                'description' => 'Your practices or service lines — used by the services sections and service detail pages.',
                'title' => 'title', 'subtitle' => 'tagline', 'image' => 'image', 'slug' => 'title',
                'fields' => [
                    ['title', 'Title', 'text', ['required', 'string', 'max:160']],
                    ['tagline', 'Short label', 'text', ['nullable', 'string', 'max:160'], 'e.g. “For leadership teams”'],
                    ['summary', 'Summary', 'textarea', ['nullable', 'string', 'max:1000']],
                    ['body', 'Full description', 'richtext', ['nullable', 'string', 'max:100000'], 'Shown on the service detail page (themes that have one).'],
                    ['features', 'Key points', 'list', ['nullable', 'string', 'max:2000'], 'One per line.'],
                    ['image', 'Image', 'image', ['nullable', 'string', 'max:255']],
                    ['stat_value', 'Highlight number', 'text', ['nullable', 'string', 'max:40'], 'e.g. 120+'],
                    ['stat_label', 'Highlight label', 'text', ['nullable', 'string', 'max:120']],
                    ['icon_svg', 'Icon (SVG code)', 'svg', ['nullable', 'string', 'max:20000'], 'Optional. Paste an SVG icon; scripts are removed.'],
                    ['meta_title', 'Meta title', 'text', ['nullable', 'string', 'max:255']],
                    ['meta_description', 'Meta description', 'textarea', ['nullable', 'string', 'max:500']],
                ],
            ],
            'case-studies' => [
                'label' => 'Case studies', 'singular' => 'case study', 'model' => CaseStudy::class, 'icon' => 'star',
                'description' => 'Portfolio and selected work.',
                'title' => 'client', 'subtitle' => 'industry', 'image' => 'image', 'slug' => 'client',
                'fields' => [
                    ['client', 'Client / project name', 'text', ['required', 'string', 'max:160']],
                    ['industry', 'Industry', 'text', ['nullable', 'string', 'max:120']],
                    ['year', 'Year', 'text', ['nullable', 'string', 'max:10']],
                    ['summary', 'Summary', 'textarea', ['nullable', 'string', 'max:1000']],
                    ['image', 'Image', 'image', ['nullable', 'string', 'max:255']],
                    ['result_value', 'Result', 'text', ['nullable', 'string', 'max:40'], 'e.g. +31%'],
                    ['result_label', 'Result label', 'text', ['nullable', 'string', 'max:120'], 'e.g. Loan volume'],
                    ['url', 'Link', 'url', ['nullable', 'string', 'max:255'], 'Optional — a page or external case study.'],
                    ['is_featured', 'Featured', 'toggle', ['boolean']],
                ],
            ],
            'team' => [
                'label' => 'Team', 'singular' => 'team member', 'model' => TeamMember::class, 'icon' => 'users',
                'description' => 'People shown in leadership and team sections. Article authors use these photos and bios.',
                'title' => 'name', 'subtitle' => 'role', 'image' => 'photo',
                'fields' => [
                    ['name', 'Name', 'text', ['required', 'string', 'max:120']],
                    ['role', 'Role', 'text', ['nullable', 'string', 'max:120']],
                    ['photo', 'Photo', 'image', ['nullable', 'string', 'max:255']],
                    ['bio', 'Short bio', 'textarea', ['nullable', 'string', 'max:1500']],
                    ['location', 'Location', 'text', ['nullable', 'string', 'max:120']],
                    ['email', 'Email', 'email', ['nullable', 'email', 'max:190']],
                    ['linkedin_url', 'LinkedIn URL', 'url', ['nullable', 'url', 'max:255']],
                    ['twitter_url', 'X / Twitter URL', 'url', ['nullable', 'url', 'max:255']],
                    ['is_leadership', 'Show in leadership sections', 'toggle', ['boolean']],
                ],
            ],
            'testimonials' => [
                'label' => 'Testimonials', 'singular' => 'testimonial', 'model' => Testimonial::class, 'icon' => 'quote',
                'description' => 'Client quotes for testimonial sections.',
                'title' => 'author', 'subtitle' => 'company', 'image' => 'photo',
                'fields' => [
                    ['quote', 'Quote', 'textarea', ['required', 'string', 'max:1500'], 'Without quotation marks — the design adds them.'],
                    ['author', 'Name', 'text', ['required', 'string', 'max:120']],
                    ['role', 'Role', 'text', ['nullable', 'string', 'max:120']],
                    ['company', 'Company', 'text', ['nullable', 'string', 'max:120']],
                    ['photo', 'Photo', 'image', ['nullable', 'string', 'max:255']],
                    ['rating', 'Rating (1–5)', 'number', ['nullable', 'integer', 'min:1', 'max:5']],
                ],
            ],
            'clients' => [
                'label' => 'Clients & logos', 'singular' => 'client', 'model' => Client::class, 'icon' => 'building-2',
                'description' => 'Logos for client strips and marquees.',
                'title' => 'name', 'subtitle' => 'url', 'image' => 'logo',
                'fields' => [
                    ['name', 'Name', 'text', ['required', 'string', 'max:120']],
                    ['logo', 'Logo', 'image', ['nullable', 'string', 'max:255'], 'Transparent PNG or SVG in the colour used by the design.'],
                    ['url', 'Website', 'url', ['nullable', 'url', 'max:255']],
                ],
            ],
            'offices' => [
                'label' => 'Offices', 'singular' => 'office', 'model' => Office::class, 'icon' => 'map-pin',
                'description' => 'Locations for the contact page.',
                'title' => 'city', 'subtitle' => 'label', 'image' => 'image',
                'fields' => [
                    ['city', 'City', 'text', ['required', 'string', 'max:120']],
                    ['label', 'Label', 'text', ['nullable', 'string', 'max:120'], 'e.g. Headquarters'],
                    ['country', 'Country', 'text', ['nullable', 'string', 'max:120']],
                    ['address', 'Address', 'textarea', ['nullable', 'string', 'max:500']],
                    ['phone', 'Phone', 'tel', ['nullable', 'string', 'max:60']],
                    ['email', 'Email', 'email', ['nullable', 'email', 'max:190']],
                    ['hours', 'Opening hours', 'text', ['nullable', 'string', 'max:120']],
                    ['image', 'Image', 'image', ['nullable', 'string', 'max:255']],
                    ['map_embed_url', 'Map embed URL', 'url', ['nullable', 'url', 'max:2000']],
                ],
            ],
            'stats' => [
                'label' => 'Key numbers', 'singular' => 'number', 'model' => Stat::class, 'icon' => 'hash',
                'description' => 'Figures for the numbers sections (animated count-up on the site).',
                'title' => 'value', 'subtitle' => 'label', 'image' => null,
                'fields' => [
                    ['value', 'Value', 'text', ['required', 'string', 'max:40'], 'e.g. 546, 94%, $240M, 1200+'],
                    ['label', 'Label', 'text', ['required', 'string', 'max:160']],
                    ['description', 'Small caption', 'text', ['nullable', 'string', 'max:255'], 'e.g. Since 2006'],
                ],
            ],
            'process' => [
                'label' => 'Process steps', 'singular' => 'step', 'model' => ProcessStep::class, 'icon' => 'list-checks',
                'description' => 'The “how we work” steps.',
                'title' => 'title', 'subtitle' => 'duration', 'image' => null,
                'fields' => [
                    ['title', 'Title', 'text', ['required', 'string', 'max:160']],
                    ['description', 'Description', 'textarea', ['nullable', 'string', 'max:1000']],
                    ['duration', 'Timing', 'text', ['nullable', 'string', 'max:120'], 'e.g. Weeks 1–2'],
                ],
            ],
        ];
    }

    public static function get(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }
}
