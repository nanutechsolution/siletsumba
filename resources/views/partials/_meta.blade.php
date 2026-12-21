@php
    $isErrorPage = $isErrorPage ?? false;
    $siteName = $settings['site_name']?->value ?? 'Silet Sumba';
    $siteDescription = trim((string) ($settings['site_description']?->value ?? ''));
    $siteLogoUrl = $siteLogoUrl ?? asset('images/logo-fallback.png');
    $defaultOgImage = asset('images/og-default.png');

    $routeName = request()->route()?->getName();
    $isSearchPage = ! $isErrorPage && request()->routeIs('articles.search');
    $isPreviewPage = request()->routeIs('admin.articles.preview');
    $isHomePage = ! $isErrorPage && request()->routeIs('home');
    $isArticlePage = ! $isErrorPage
        && request()->routeIs('articles.show')
        && isset($article)
        && $article instanceof \App\Models\Article
        && (string) request()->route('slug') === (string) $article->slug;
    $isCategoryPage = ! $isErrorPage
        && request()->routeIs('articles.category')
        && isset($category)
        && $category instanceof \App\Models\Category;
    $isTagPage = ! $isErrorPage
        && request()->routeIs('tags.show')
        && isset($tag)
        && $tag instanceof \App\Models\Tag;
    $isPageShow = ! $isErrorPage
        && request()->routeIs('page.show')
        && isset($page)
        && $page instanceof \App\Models\Page;

    $cleanText = function (?string $value, int $limit = 155): string {
        $text = html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));

        return $text === '' ? '' : Str::limit($text, $limit, '...');
    };

    $buildTitle = function (string $primary, bool $withSite = true) use ($siteName): string {
        $primary = trim((string) preg_replace('/\s+/u', ' ', strip_tags(html_entity_decode($primary, ENT_QUOTES | ENT_HTML5, 'UTF-8'))));
        if ($primary === '') {
            $primary = $siteName;
        }

        if (! $withSite) {
            return mb_strlen($primary) > 60 ? Str::limit($primary, 57, '...') : $primary;
        }

        $suffix = ' - ' . $siteName;
        if (mb_strlen($primary . $suffix) <= 60) {
            return $primary . $suffix;
        }

        return mb_strlen($primary) > 70 ? Str::limit($primary, 67, '...') : $primary;
    };

    $pageNumber = max(1, (int) request()->integer('page', 1));
    $canonicalWithPage = function (string $base) use ($pageNumber): string {
        if ($pageNumber <= 1) {
            return $base;
        }

        return $base . (str_contains($base, '?') ? '&' : '?') . 'page=' . $pageNumber;
    };

    $metaRobots = $metaRobots ?? 'index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1';
    $metaCanonical = null;
    $metaTitle = $siteName . ' - Berita Terbaru Sumba';
    $metaDescription = $cleanText($siteDescription, 155)
        ?: 'Portal berita terbaru dan terpercaya dari Sumba. Update politik, ekonomi, budaya, dan peristiwa penting hari ini.';
    $metaImage = $defaultOgImage;
    $metaImageWidth = 1200;
    $metaImageHeight = 630;
    $ogType = 'website';
    $publishedTime = null;
    $modifiedTime = null;
    $articleMedia = null;

    if ($isErrorPage) {
        $metaRobots = 'noindex, follow';
        $metaTitle = 'Halaman tidak tersedia - ' . $siteName;
        $metaDescription = 'Halaman yang Anda cari tidak dapat diakses. Jelajahi berita terbaru dari ' . $siteName . '.';
    } elseif ($isArticlePage) {
        $articleMedia = $article->getFirstMedia('images');
        if ($articleMedia) {
            $metaImage = $articleMedia->getUrl();
            $imageDimensions = \App\Support\MediaImage::dimensions($articleMedia);
            $metaImageWidth = $imageDimensions['width'] ?? null;
            $metaImageHeight = $imageDimensions['height'] ?? null;
        }

        $metaTitle = $buildTitle($article->title);
        $metaDescription = $cleanText($article->excerpt ?: $article->content, 155)
            ?: 'Baca berita terbaru dari ' . $siteName . '.';
        $metaCanonical = route('articles.show', $article->slug);
        $ogType = 'article';
        $publishedAt = $article->scheduled_at ?? $article->created_at;
        $modifiedAt = $article->updated_at ?? $publishedAt;
        $publishedTime = $publishedAt?->toIso8601String() ?? now()->toIso8601String();
        $modifiedTime = $modifiedAt?->toIso8601String() ?? $publishedTime;
    } elseif ($isCategoryPage) {
        $hasPublishedArticles = (isset($hero) && $hero)
            || (isset($latestArticles) && is_object($latestArticles) && method_exists($latestArticles, 'total') && $latestArticles->total() > 0);
        $metaTitle = $buildTitle('Berita ' . $category->name . ' Terbaru');
        $metaDescription = $cleanText($category->description ?? '', 155)
            ?: 'Berita terbaru kategori ' . $category->name . ' di Sumba.';
        $metaCanonical = $canonicalWithPage(route('articles.category', $category->slug));
        if (! $hasPublishedArticles) {
            $metaRobots = 'noindex, follow';
        }
    } elseif ($isTagPage) {
        $hasPublishedArticles = (isset($hero) && $hero)
            || (isset($latestArticles) && is_object($latestArticles) && method_exists($latestArticles, 'total') && $latestArticles->total() > 0);
        $metaTitle = $buildTitle('Tag: ' . $tag->name);
        $metaDescription = 'Berita terbaru dengan tag ' . $tag->name . ' di ' . $siteName . '.';
        $metaCanonical = $canonicalWithPage(route('tags.show', $tag->slug));
        if (! $hasPublishedArticles) {
            $metaRobots = 'noindex, follow';
        }
    } elseif ($isPageShow) {
        $metaTitle = $buildTitle($page->title);
        $metaDescription = $cleanText($page->content, 155)
            ?: $page->title . ' - ' . $siteName;
        $metaCanonical = route('page.show', $page->slug);
    } elseif ($isSearchPage) {
        $searchQuery = trim((string) request('q', ''));
        $metaTitle = $searchQuery !== ''
            ? $buildTitle('Hasil pencarian: ' . $searchQuery)
            : $buildTitle('Pencarian berita');
        $metaDescription = $searchQuery !== ''
            ? 'Hasil pencarian berita "' . $searchQuery . '" di ' . $siteName . '.'
            : 'Cari berita terbaru dan terpercaya di ' . $siteName . '.';
        $metaRobots = 'noindex, follow';
        $metaCanonical = null;
    } elseif ($isHomePage) {
        $metaCanonical = $canonicalWithPage(url('/'));
    } elseif ($isPreviewPage) {
        $metaRobots = 'noindex, nofollow';
        $metaTitle = 'Pratinjau berita - ' . $siteName;
        $metaDescription = 'Pratinjau berita yang belum dipublikasikan.';
        $metaCanonical = null;
    }

    $articleJson = null;
    if ($isArticlePage && ! $isPreviewPage && ! str_contains((string) $metaRobots, 'noindex')) {
        $schemaImage = [
            '@type' => 'ImageObject',
            'url' => $metaImage,
        ];
        if ($metaImageWidth && $metaImageHeight) {
            $schemaImage['width'] = $metaImageWidth;
            $schemaImage['height'] = $metaImageHeight;
        }

        if ($article->user) {
            $author = [
                '@type' => 'Person',
                'name' => $article->user->name,
            ];
            $authorMedia = $article->user->getFirstMedia('profile_photos');
            if ($authorMedia) {
                $author['image'] = $authorMedia->getUrl('small');
            }
        } else {
            $author = [
                '@type' => 'Organization',
                'name' => $siteName,
                'url' => url('/'),
            ];
        }

        $logo = [
            '@type' => 'ImageObject',
            'url' => $siteLogoUrl,
        ];
        $logoDimensions = \App\Support\MediaImage::dimensionsFromUrl($siteLogoUrl);
        if (! $logoDimensions && str_contains($siteLogoUrl, 'logo-fallback.png')) {
            $logoDimensions = ['width' => 512, 'height' => 512];
        }
        if ($logoDimensions) {
            $logo['width'] = $logoDimensions['width'];
            $logo['height'] = $logoDimensions['height'];
        }

        $articleJson = [
            '@context' => 'https://schema.org',
            '@type' => 'NewsArticle',
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => $metaCanonical ?: url()->current(),
            ],
            'url' => $metaCanonical ?: url()->current(),
            'headline' => Str::limit($article->title, 110, '...'),
            'image' => [$schemaImage],
            'datePublished' => $publishedTime,
            'dateModified' => $modifiedTime,
            'author' => $author,
            'publisher' => [
                '@type' => 'Organization',
                'name' => $siteName,
                'url' => url('/'),
                'logo' => $logo,
            ],
            'description' => $metaDescription,
            'keywords' => $article->tags?->pluck('name')->implode(', ') ?? '',
            'articleSection' => $article->category?->name,
            'inLanguage' => 'id-ID',
            'isAccessibleForFree' => true,
        ];
    }
@endphp

<!-- Primary Meta Tags -->
<title>{{ $metaTitle }}</title>
<meta name="description" content="{{ $metaDescription }}">
@if ($metaCanonical)
<link rel="canonical" href="{{ $metaCanonical }}">
@endif
<meta name="robots" content="{{ $metaRobots }}">
@if ($isArticlePage && $articleMedia)
<link rel="preload" as="image" href="{{ $articleMedia->getUrl('responsive') }}" imagesrcset="{{ $articleMedia->getSrcset('responsive') }}" imagesizes="(max-width: 1024px) 100vw, 800px" fetchpriority="high">
@elseif ($isHomePage && isset($hero) && $hero instanceof \App\Models\Article && $hero->hasMedia('images'))
@php $heroMedia = $hero->getFirstMedia('images'); @endphp
<link rel="preload" as="image" href="{{ $heroMedia->getUrl('responsive') }}" imagesrcset="{{ $heroMedia->getSrcset('responsive') }}" imagesizes="(max-width: 1024px) 100vw, 800px" fetchpriority="high">
@endif

<!-- Open Graph / Facebook -->
<meta property="og:type" content="{{ $ogType }}">
<meta property="og:title" content="{{ $metaTitle }}">
<meta property="og:description" content="{{ $metaDescription }}">
<meta property="og:image" content="{{ $metaImage }}">
@if ($metaImageWidth && $metaImageHeight)
<meta property="og:image:width" content="{{ $metaImageWidth }}">
<meta property="og:image:height" content="{{ $metaImageHeight }}">
@endif
<meta property="og:url" content="{{ $metaCanonical ?: url()->current() }}">
<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:locale" content="id_ID">
@if ($isArticlePage)
<meta property="article:published_time" content="{{ $publishedTime }}">
<meta property="article:modified_time" content="{{ $modifiedTime }}">
<meta property="article:author" content="{{ $article->user->name ?? 'Redaksi' }}">
@if ($article->category)
<meta property="article:section" content="{{ $article->category->name }}">
@endif
    @foreach ($article->tags as $tagItem)
        <meta property="article:tag" content="{{ $tagItem->name }}">
    @endforeach
@endif

<!-- Twitter Card -->
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $metaTitle }}">
<meta name="twitter:description" content="{{ $metaDescription }}">
<meta name="twitter:image" content="{{ $metaImage }}">
<meta name="twitter:site" content="@siletsumba">
<meta name="twitter:creator" content="@siletsumba">

@if ($articleJson)
    <script type="application/ld+json">
            {!! json_encode($articleJson, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT) !!}
        </script>
@endif
