{{-- Indeks sitemap: halaman (beranda + kategori), berita per berkas, dan sitemap Google News. --}}
<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  @foreach ($berkas as $item)
    <sitemap>
      <loc>{{ $item['url'] }}</loc>
      @if ($item['lastmod'])
        <lastmod>{{ $item['lastmod'] }}</lastmod>
      @endif
    </sitemap>
  @endforeach
</sitemapindex>
