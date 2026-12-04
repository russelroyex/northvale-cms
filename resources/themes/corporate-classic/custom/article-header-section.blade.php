{{-- Blog article header: generated design, bound to the post being viewed. --}}
@php $post = $ctx['post'] ?? null; @endphp
@if(!$post)
@include('themes::corporate-classic.sections.article-header-section')
@else
<section class="article-header-section" data-screen-label="Article header" id="top">
<div class="container article-header__div"><span class="article-header__span"></span><span class="article-header__span"></span><span class="article-header__span"></span><span class="article-header__span-2"></span></div>
<div class="article-header__div-2"></div>
<div class="article-header__div-3">
<div class="article-header__div-4"><a class="article-header__a" href="{{ $c['a1'] ?? '' }}">{{ $c['t1'] ?? '' }}</a><span class="article-header__span-3"></span><a class="article-header__a" href="{{ $c['a2'] ?? '' }}">{{ $c['t2'] ?? '' }}</a><span class="article-header__span-3"></span><span class="article-header__span-4">{{ mb_strtoupper($post->category?->name ?? '') }}</span></div>
<h1 class="article-header__h1">
@php [$l1, $l2] = $post->titleLines(); @endphp<span class="article-header__span-5"><span class="article-header__span-6" style="transform: none;">{{ $l1 }}</span></span>
@if($l2 !== '')<span class="article-header__span-7"><span class="article-header__span-8" style="transform: none;">{{ $l2 }}</span></span>@endif
</h1>
<p class="article-header__p" style="opacity: 1;">{{ $post->excerpt }}</p>
<div class="article-header__div-5" style="opacity: 1;">
<div class="article-header__div-6">@if($post->author_photo)<img alt="{{ $post->author_name }}" class="article-header__img" src="{{ $post->author_photo }}"/>@endif<div><div class="article-header__div-7">{{ $post->author_name }}</div><div class="article-header__div-8">{{ mb_strtoupper(collect([$post->author_role, $post->published_at?->translatedFormat('M d, Y'), $post->readMinutes() . ' ' . __('min read')])->filter()->implode(' · ')) }}</div></div></div>
<div class="article-header__div-9"><a aria-label="Share on LinkedIn" class="article-header__a-2" href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode($post->url()) }}" target="_blank" rel="noopener"><span class="article-header__span-9"></span></a><a aria-label="Share on X" class="article-header__a-2" href="https://twitter.com/intent/tweet?url={{ urlencode($post->url()) }}&amp;text={{ urlencode($post->title) }}" target="_blank" rel="noopener"><span class="article-header__span-10"></span></a><a aria-label="Share by email" class="article-header__a-2" href="mailto:?subject={{ rawurlencode($post->title) }}&amp;body={{ rawurlencode($post->url()) }}"><span class="article-header__span-11"></span></a><a aria-label="Copy link" class="article-header__a-2" href="{{ $post->url() }}" onclick="event.preventDefault();navigator.clipboard&&navigator.clipboard.writeText(this.href)"><span class="article-header__span-12"></span></a></div>
</div>
</div></section>
@endif
