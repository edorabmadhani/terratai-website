<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($bagian as $b)
    <sitemap>
        <loc>{{ $b['loc'] }}</loc>
@if ($b['lastmod'])
        <lastmod>{{ $b['lastmod']->toAtomString() }}</lastmod>
@endif
    </sitemap>
@endforeach
</sitemapindex>
