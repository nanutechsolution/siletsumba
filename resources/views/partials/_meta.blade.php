@php
    $isArticlePage = request()->routeIs('articles.show') && isset($article) && $article instanceof \App\Models\Article;
    $siteName = $settings['site_name']?->value ?? 'Silet Sumba';
    $siteLogoUrl = $siteLogoUrl ?? asset('images/logo-fallback.png');
    $defaultOgImage = asset('images/og-default.png');

    // Default untuk home atau halaman yang tidak spesifik
    $metaTitle = $siteName . ' - Berita Terbaru Sumba';
    $metaDescription =
        'Portal berita terbaru dan terpercaya dari Sumba. Update politik, ekonomi, budaya, dan peristiwa penting hari ini.';

    if ($isArticlePage) {
        $metaTitle = Str::limit($article->title, 60) . ' - ' . $siteName;
        $metaDescription = $article->excerpt ?? Str::words(strip_tags($article->content), 25, '...');
    } elseif (request()->routeIs('articles.category') && isset($category)) {
        $metaTitle = $category->name . ' - ' . $siteName;
        $metaDescription = $category->description ?? 'Berita terbaru kategori ' . $category->name . ' di Sumba.';
    } elseif (request()->routeIs('tags.show') && isset($tag)) {
        $metaTitle = 'Tag: ' . $tag->name . ' - ' . $siteName;
        $metaDescription = 'Berita terbaru dengan tag ' . $tag->name . ' di Silet Sumba.';
    } elseif (request()->routeIs('page.show') && isset($page)) {
        $metaTitle = Str::limit($page->title, 60) . ' - ' . $siteName;
        $metaDescription = $page->excerpt ?? Str::words(strip_tags($page->content), 25, '...');
    }

    $articleImage = $isArticlePage && $article->hasMedia('images') && $article->getFirstMedia('images')
        ? $article->getFirstMediaUrl('images', 'thumb')
        : null;
    $metaImage = $articleImage ?: $defaultOgImage;

    $metaUrl = url()->current();
    $publishedTime =
        $isArticlePage && $article->created_at ? $article->created_at->toIso8601String() : now()->toIso8601String();
    $modifiedTime =
        $isArticlePage && $article->updated_at ? $article->updated_at->toIso8601String() : $publishedTime;
    $ogType = $isArticlePage ? 'article' : 'website';
@endphp


<!-- Primary Meta Tags -->
<title>{{ $metaTitle }}</title>
<meta name="description" content="{{ $metaDescription }}">
<link rel="canonical" href="{{ $metaUrl }}" />
<meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1">

<!-- Open Graph / Facebook -->
<meta property="og:type" content="{{ $ogType }}">
<meta property="og:title" content="{{ $metaTitle }}">
<meta property="og:description" content="{{ $metaDescription }}">
<meta property="og:image" content="{{ $metaImage }}">
<meta property="og:url" content="{{ $metaUrl }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:site_name" content="{{ $siteName }}">
@if ($isArticlePage)
<meta property="article:published_time" content="{{ $publishedTime }}">
<meta property="article:modified_time" content="{{ $modifiedTime }}">
<meta property="article:author" content="{{ $article->user->name ?? 'Redaksi' }}">
    @foreach ($article->tags as $tag)
        <meta property="article:tag" content="{{ $tag->name }}">
    @endforeach
@endif

<!-- Twitter Card -->
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $metaTitle }}">
<meta name="twitter:description" content="{{ $metaDescription }}">
<meta name="twitter:image" content="{{ $metaImage }}">
<meta name="twitter:site" content="@siletsumba">
<meta name="twitter:creator" content="@siletsumba">
@php
    $articleJson = $isArticlePage
        ? [
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => url()->current(),
            ],
            'headline' => $article->title ?? $siteName,
            'image' => [
                $articleImage ?: $defaultOgImage,
            ],
            'datePublished' =>
                $article->scheduled_at ?? $article->created_at
                    ? ($article->scheduled_at ?? $article->created_at)->toIso8601String()
                    : now()->toIso8601String(),
            'dateModified' =>
                $article->updated_at ?? ($article->scheduled_at ?? $article->created_at)
                    ? ($article->updated_at ?? ($article->scheduled_at ?? $article->created_at))->toIso8601String()
                    : now()->toIso8601String(),
            'author' => [
                '@type' => 'Person',
                'name' => $article->user?->name ?? 'Redaksi',
                'url' => $article->user ? url('/penulis/' . $article->user->id) : url('/redaksi'),
                'image' => $article->user?->hasMedia('profile_photos')
                    ? $article->user->getFirstMediaUrl('profile_photos', 'small')
                    : $siteLogoUrl,
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => $siteName,
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => $siteLogoUrl,
                ],
            ],
            'description' => $article->excerpt ?? Str::limit(strip_tags($article->content ?? ''), 160),
            'keywords' => $article->tags?->pluck('name')->implode(', ') ?? '',
        ]
        : null;
@endphp

@if ($articleJson)
    <script type="application/ld+json">
            {!! json_encode($articleJson, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT) !!}
        </script>
@endif
