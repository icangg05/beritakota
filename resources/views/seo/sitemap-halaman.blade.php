{{-- Beranda dan kategori yang punya berita; lastmod = waktu terbit berita terbarunya. --}}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <url>
    <loc>{{ route('home') }}</loc>
    @if ($terbaru)
      <lastmod>{{ $terbaru }}</lastmod>
    @endif
  </url>
  @foreach ($categories as $category)
    <url>
      <loc>{{ $category->url() }}</loc>
      <lastmod>{{ \Illuminate\Support\Carbon::parse($category->posts_max_created_at)->toAtomString() }}</lastmod>
    </url>
  @endforeach
</urlset>
