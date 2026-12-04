{{-- Single article: the blog post being viewed, or a legal page's own text, in this theme's article design. --}}
@php
    $post = $ctx['post'] ?? null;
    $pg = $ctx['page'] ?? null;
    $doc = null;
    if ($post) {
        $author = $post->author_name ? \App\Models\TeamMember::where('name', $post->author_name)->first() : null;
        $doc = ['html' => app(\App\Cms\Prose::class)->decorate($post->body, $manifest['prose'] ?? [])['html'],
            'author' => $post->author_name, 'author_role' => $post->author_role ?: $author?->role, 'author_photo' => $post->author_photo ?: $author?->photo];
    } elseif ($pg && $pg->template === 'legal' && $pg->body) {
        $doc = ['html' => app(\App\Cms\Prose::class)->decorate($pg->body, $manifest['prose'] ?? [])['html'], 'author' => null, 'author_role' => null, 'author_photo' => null];
    }
@endphp
@if(!$doc)
@include('themes::swiss-studio.sections.article-section')
@else
<section class="article-section" data-screen-label="Article" id="article"><div class="article__div"><span class="article__span"></span><span class="article__span"></span><span class="article__span"></span><span class="article__span"></span><span class="article__span"></span><span class="article__span-2"></span></div><div class="article__div-2"><div class="article__div-3">{!! $doc['html'] !!}@if($doc['author'])<div class="article__div-4"><img alt="{{ $doc['author'] }}" class="article__img" src="{{ $doc['author_photo'] }}"/><div><div class="article__div-5">{{ $doc['author'] }}</div><div class="article__div-6">{{ $doc['author_role'] }}</div></div></div>@endif</div></div></section>
@endif
