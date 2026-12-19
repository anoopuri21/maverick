@extends('layouts.app')

@section('title', ($post->meta_title ?? $post->title) . ' | Maverick Business Academy')
@section('meta_description', $post->meta_description ?? $post->excerpt)

@push('head')
    @include('partials.seo-meta', ['seo' => (object) [
        'meta_title' => ($post->meta_title ?? $post->title) . ' | Maverick Business Academy',
        'meta_description' => $post->meta_description ?? $post->excerpt,
        'og_image_url' => $post->resolvedFeaturedImageUrl(),
        'og_type' => 'article',
    ]])
@endpush

@push('styles')
    <link rel="stylesheet" href="{{ cached_asset('css/pages/blog.css') }}">
    <link rel="stylesheet" href="{{ cached_asset('css/pages/article-sidebar.css') }}">
@endpush

@section('content')
<div class="blog-detail">

    {{-- ═══════════════════════════════════════════
         READING PROGRESS BAR
    ════════════════════════════════════════════ --}}
    <div id="blog-progress-bar" class="blog-progress-bar" aria-hidden="true">
        <div id="blog-progress-fill" class="blog-progress-fill"></div>
    </div>

    {{-- ═══════════════════════════════════════════
         SHORT CINEMATIC HERO
    ════════════════════════════════════════════ --}}
    <section class="blog-detail-hero" aria-label="Article Hero">
        <div class="blog-detail-hero__bg" aria-hidden="true">
            <div class="blog-detail-hero__gradient"></div>
            <div class="blog-detail-hero__noise"></div>
            <div class="blog-detail-hero__corners">
                <div class="blog-detail-hero__corner blog-detail-hero__corner--tl"></div>
                <div class="blog-detail-hero__corner blog-detail-hero__corner--tr"></div>
                <div class="blog-detail-hero__corner blog-detail-hero__corner--bl"></div>
                <div class="blog-detail-hero__corner blog-detail-hero__corner--br"></div>
            </div>
        </div>
        <div class="container blog-detail-hero__content">
            <span class="blog-detail-hero__eyebrow">
                <span class="blog-detail-hero__eyebrow-line" aria-hidden="true"></span>
                BLOGS
            </span>
            <h1 class="blog-detail-hero__title">
                {{ $post->title }}
            </h1>
            @if(!empty($post->excerpt))
                <p class="blog-detail-hero__excerpt">{{ $post->excerpt }}</p>
            @endif
            <div class="blog-detail-hero__scroll-hint" aria-hidden="true">
                <span class="blog-detail-hero__scroll-text">Scroll to read</span>
                <span class="blog-detail-hero__scroll-arrow" data-lucide="chevron-down"></span>
            </div>
        </div>
    </section>

    {{-- ═══════════════════════════════════════════
         ARTICLE HEADER (white section)
    ════════════════════════════════════════════ --}}
    <header class="blog-article-header">
        <div class="container">
            <div class="blog-article-header__inner">
                <div class="blog-article-header__meta">
                    <div class="blog-article-header__author">
                        @if($url = mlp_image_url($post->author_avatar_url ?? null, ['w' => 64]))
                            <img src="{{ $url }}"
                                 alt="{{ $post->author_name }}"
                                 class="blog-article-header__author-avatar"
                                 width="32" height="32" loading="lazy" decoding="async">
                        @else
                            <span class="blog-article-header__author-avatar" aria-hidden="true">
                                {{ strtoupper(mb_substr($post->author_name ?? 'M', 0, 1)) }}
                            </span>
                        @endif
                        <span class="blog-article-header__author-name">
                            {{ $post->author_name ?? 'Maverick Business Academy' }}
                        </span>
                    </div>
                    @if($post->published_at)
                        <span class="blog-article-header__divider" aria-hidden="true">|</span>
                        <time class="blog-article-header__date" datetime="{{ $post->published_at }}">
                            {{ \Carbon\Carbon::parse($post->published_at)->format('M d, Y') }}
                        </time>
                    @endif
                    @if($post->reading_time_minutes)
                        <span class="blog-article-header__divider" aria-hidden="true">|</span>
                        <span class="blog-article-header__reading-time">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="12" height="12" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"/>
                                <polyline points="12 6 12 12 16 14"/>
                            </svg>
                            {{ $post->reading_time_minutes }} min read
                        </span>
                    @endif
                </div>
            </div>
        </div>
    </header>

    {{-- ═══════════════════════════════════════════
         FEATURED IMAGE
    ════════════════════════════════════════════ --}}
    @if($post->hasImage())
    <div class="blog-featured-image-wrap">
        <div class="container">
            <div class="blog-featured-image-box--inner">
                <figure class="blog-featured-image-box">
                    <img src="{{ mlp_image_url($post->resolvedFeaturedImageUrl(), ['w' => 1200]) }}"
                         alt="{{ $post->resolvedFeaturedImageAlt() ?: $post->title }}"
                         width="1200" height="675"
                         loading="eager" fetchpriority="high" decoding="async">
                    @if($post->resolvedFeaturedImageAlt())
                        <figcaption class="blog-featured-image-caption">
                            <span class="blog-featured-image-caption-mark" aria-hidden="true">◆</span>
                            {{ $post->resolvedFeaturedImageAlt() }}
                        </figcaption>
                    @endif
                </figure>
            </div>
        </div>
    </div>
    @endif

    {{-- ═══════════════════════════════════════════
         TWO-COLUMN LAYOUT: Body + Sidebar
    ════════════════════════════════════════════ --}}
    <div class="container">
        <div class="blog-detail-layout">

            {{-- ── MAIN: Article Body ── --}}
            <div class="blog-detail-main">
                <div class="blog-article-body">
                    {!! rich_html($post->content) !!}
                </div>

                {{-- Editorial Signature --}}
                <div class="blog-article-signature" aria-hidden="true">
                    <span class="blog-article-signature__rule"></span>
                    <span class="blog-article-signature__mark">MBA &mdash; Blog</span>
                    <span class="blog-article-signature__rule"></span>
                </div>
            </div>

            {{-- ── SIDEBAR ── --}}
            <aside class="blog-detail-sidebar" aria-label="Article navigation">

                @include('partials.article-sidebar', ['article' => $post, 'shareTitle' => 'Share This Article'])

            </aside>

        </div>
    </div>

    {{-- ═══════════════════════════════════════════
         RELATED POSTS
    ════════════════════════════════════════════ --}}
    @if(($relatedPosts ?? collect())->isNotEmpty())
    <section class="blog-related" aria-labelledby="related-posts-heading">
        <div class="container">
            <div class="blog-related__header">
                <h2 class="blog-related__title" id="related-posts-heading">
                    Continue Reading <span class="blog-related__title-em">More Insights</span>
                </h2>
            </div>
            <div class="blog-related__grid">
                @foreach($relatedPosts as $relatedPost)
                    <article class="blog-card">
                        <div class="blog-card__image">
                            <div class="blog-card__image-accent" aria-hidden="true"></div>
                            @if($relatedPost->hasImage())
                                <img src="{{ mlp_image_url($relatedPost->resolvedFeaturedImageUrl(), ['w' => 400]) }}"
                                     alt="{{ $relatedPost->resolvedFeaturedImageAlt() ?: $relatedPost->title }}"
                                     width="400" height="250"
                                     loading="lazy" decoding="async">
                            @else
                                <div class="blog-card__thumb-fallback" aria-hidden="true">
                                    {{ strtoupper(mb_substr($relatedPost->title, 0, 2)) }}
                                </div>
                            @endif
                            <span class="blog-card__category">Blog</span>
                        </div>
                        <div class="blog-card__body">
                            <h3 class="blog-card__title">
                                <a href="{{ route('insights.show', $relatedPost->slug) }}">
                                    {{ $relatedPost->title }}
                                </a>
                            </h3>
                            @if(!empty($relatedPost->excerpt))
                                <p class="blog-card__excerpt">{{ $relatedPost->excerpt }}</p>
                            @endif
                            <div class="blog-card__author">
                                    @if($url = mlp_image_url($relatedPost->author_avatar_url ?? null, ['w' => 56]))
                                    <img src="{{ $url }}"
                                         alt="{{ $relatedPost->author_name }}"
                                         class="blog-card__author-avatar"
                                         width="28" height="28" loading="lazy" decoding="async">
                                @else
                                    <span class="blog-card__author-avatar" aria-hidden="true">
                                        {{ strtoupper(mb_substr($relatedPost->author_name ?? 'M', 0, 1)) }}
                                    </span>
                                @endif
                                <div class="blog-card__author-info">
                                    <span class="blog-card__author-name">
                                        {{ $relatedPost->author_name ?? 'Maverick Business Academy' }}
                                    </span>
                                    <div class="blog-card__author-meta">
                                        @if($relatedPost->published_at)
                                            <time datetime="{{ $relatedPost->published_at }}">
                                                {{ \Carbon\Carbon::parse($relatedPost->published_at)->format('M d, Y') }}
                                            </time>
                                        @endif
                                        @if($relatedPost->published_at && $relatedPost->reading_time_minutes)
                                            <span class="blog-card__author-meta-sep" aria-hidden="true">·</span>
                                        @endif
                                        @if($relatedPost->reading_time_minutes)
                                            <span>{{ $relatedPost->reading_time_minutes }} min read</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="blog-card__footer">
                            <a href="{{ route('insights.show', $relatedPost->slug) }}" class="blog-card__cta">
                                Read Article
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14" aria-hidden="true">
                                    <path d="M5 12h14M12 5l7 7-7 7"/>
                                </svg>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    @include('sections.final-cta')
</div>
@endsection

@push('scripts')
    <script src="{{ cached_asset('assets/js/blog.js') }}" defer></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        // Copy-to-clipboard for share bar
        var copyBtns = document.querySelectorAll('[data-copy-url]');
        copyBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var url = btn.getAttribute('data-copy-url');
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(url).then(function () {
                        var original = btn.innerHTML;
                        btn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="16" height="16" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>';
                        btn.style.background = 'var(--color-mba-blue, #0f2983)';
                        btn.style.color = '#fff';
                        setTimeout(function () {
                            btn.innerHTML = original;
                            btn.style.background = '';
                            btn.style.color = '';
                        }, 2000);
                    });
                }
            });
        });
    });
    </script>
@endpush
