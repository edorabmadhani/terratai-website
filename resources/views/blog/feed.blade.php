<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
    <channel>
        <title>Blog {{ $situs->nama_komunitas }}</title>
        <link>{{ route('blog.index') }}</link>
        <atom:link href="{{ route('blog.feed') }}" rel="self" type="application/rss+xml" />
        <description>{{ $situs->tagline }}</description>
        <language>id</language>
@foreach ($daftar as $a)
        <item>
            <title>{{ $a->judul }}</title>
            <link>{{ $a->url() }}</link>
            <guid isPermaLink="true">{{ $a->url() }}</guid>
            <pubDate>{{ $a->terbit_at->toRssString() }}</pubDate>
            <description>{{ $a->ringkasan }}</description>
@if ($a->penulis)
            <author>{{ $a->penulis->namaPublik() }}</author>
@endif
        </item>
@endforeach
    </channel>
</rss>
