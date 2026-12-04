{{-- Blog article body: the post's rich text rendered with this theme's article classes (see theme.json "prose"). --}}
@php
    $post = $ctx['post'] ?? null;
    if ($post) {
        $prose = app(\App\Cms\Prose::class)->decorate($post->body, $manifest['prose'] ?? []);
        $prev = \App\Models\Post::published()->where('published_at', '<', $post->published_at)->orderByDesc('published_at')->first();
        $next = \App\Models\Post::published()->where('published_at', '>', $post->published_at)->orderBy('published_at')->first();
        $author = $post->author_name ? \App\Models\TeamMember::where('name', $post->author_name)->first() : null;
    }
@endphp
@if(!$post)
@include('themes::corporate-classic.sections.article-body-section')
@else
<section class="article-body-section" data-screen-label="Article body" id="article">
<div class="article-body__div" data-r="rdfa6d9e" style="grid-template-columns: 300px minmax(0px, 1fr);">
<aside class="article-body__aside" data-r="r87f490e" style="position: sticky;">
<div class="article-body__div-2">
<div class="article-body__div-3">{{ $c['t1'] ?? '' }}</div>
@foreach($prose['toc'] as $t)<a class="article-body__a" href="#{{ $t['id'] }}"><span class="article-body__span">{{ $t['n'] }}</span>{{ $t['text'] }}</a>@endforeach
<div class="article-body__div-4"><div class="article-body__div-5">@foreach(($c['g2'] ?? []) as $g1)<span>{{ $g1['t1'] ?? '' }}</span>@endforeach</div><div class="article-body__div-6"><div class="article-body__div-7" style="width: 0%;"></div></div></div>
</div>
<div class="article-body__div-8">
<div class="article-body__div-9">{{ $c['t2'] ?? '' }}</div>
<p class="article-body__p">{{ $c['t3'] ?? '' }}</p>
<a class="article-body__a-2" href="{{ $c['a1'] ?? '' }}">{{ $c['t4'] ?? '' }} <span data-arrow="">→</span></a>
</div>
</aside>
<article class="article-body__article">
{!! $prose['html'] !!}
@php $tags = $post->tags ?: ($post->category ? [$post->category->name] : []); @endphp
@if($tags)<div class="article-body__div-15">
@foreach($tags as $tag)<a class="article-body__a-3" href="{{ url('/blog') }}{{ $post->category && $tag === $post->category->name ? '?category=' . $post->category->slug : '' }}">{{ $tag }}</a>@endforeach
</div>@endif
@if($post->author_name)<div class="article-body__div-16">
@if($post->author_photo)<img alt="{{ $post->author_name }}" class="article-body__img-2" src="{{ $post->author_photo }}"/>@endif
<div class="article-body__div-17">
<div class="article-body__div-18">{{ $c['t20'] ?? '' }}</div>
<div class="article-body__div-19">{{ $post->author_name }}</div>
@if($author?->bio)<p class="article-body__p-4">{{ $author->bio }}</p>@elseif($post->author_role)<p class="article-body__p-4">{{ $post->author_role }}</p>@endif
</div>
<a class="article-body__a-4" href="{{ $c['a6'] ?? '' }}">{{ $c['t23'] ?? '' }}</a>
</div>@endif
<div class="article-body__div-20">
@if($prev)<a class="article-body__a-5" href="{{ $prev->url() }}"><span class="article-body__span-6"><span data-arrow="">←</span> {{ $c['t24'] ?? '' }}</span><span class="article-body__span-7">{{ $prev->title }}</span></a>@else<span></span>@endif
@if($next)<a class="article-body__a-6" href="{{ $next->url() }}"><span class="article-body__span-6">{{ $c['t26'] ?? '' }} <span data-arrow="">→</span></span><span class="article-body__span-7">{{ $next->title }}</span></a>@endif
</div>
</article>
</div></section>
@endif
