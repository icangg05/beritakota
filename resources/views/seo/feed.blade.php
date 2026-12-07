{{-- RSS 2.0 berita terbaru (seluruh portal atau satu kategori). Ringkasan saja; isi lengkap dibaca di portal. --}}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:dc="http://purl.org/dc/elements/1.1/"
  xmlns:media="http://search.yahoo.com/mrss/">
  <channel>
    <title>{{ \App\Support\Seo::teksXml($judul) }}</title>
    <link>{{ $tautan }}</link>
    <description>{{ \App\Support\Seo::teksXml($deskripsi) }}</description>
    <language>id-ID</language>
    <lastBuildDate>{{ ($posts->first()?->created_at ?? now())->toRssString() }}</lastBuildDate>
    <atom:link href="{{ $alamat }}" rel="self" type="application/rss+xml" />
    <image>
      <url>{{ asset('image/apple-touch-icon.png') }}</url>
      <title>{{ \App\Support\Seo::teksXml($judul) }}</title>
      <link>{{ $tautan }}</link>
    </image>
    @foreach ($posts as $post)
      <item>
        <title>{{ \App\Support\Seo::teksXml($post->title) }}</title>
        <link>{{ $post->url() }}</link>
        <guid isPermaLink="true">{{ $post->url() }}</guid>
        <pubDate>{{ $post->created_at->toRssString() }}</pubDate>
        <dc:creator>{{ \App\Support\Seo::teksXml($post->authorName()) }}</dc:creator>
        @foreach ($post->categories as $category)
          <category>{{ \App\Support\Seo::teksXml($category->name) }}</category>
        @endforeach
        <description>{{ \App\Support\Seo::teksXml($post->excerpt(55)) }}</description>
        @if ($post->hasImage())
          <media:content url="{{ $post->imageUrl() }}" medium="image" />
        @endif
      </item>
    @endforeach
  </channel>
</rss>
