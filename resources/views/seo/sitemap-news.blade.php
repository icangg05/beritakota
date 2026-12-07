{{-- Sitemap Google News: hanya berita yang terbit dua hari terakhir. --}}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
  xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">
  @foreach ($posts as $post)
    <url>
      <loc>{{ $post->url() }}</loc>
      <news:news>
        <news:publication>
          <news:name>{{ \App\Support\Seo::teksXml(config('app.name')) }}</news:name>
          <news:language>id</news:language>
        </news:publication>
        <news:publication_date>{{ $post->created_at->toAtomString() }}</news:publication_date>
        <news:title>{{ \App\Support\Seo::teksXml($post->title) }}</news:title>
      </news:news>
    </url>
  @endforeach
</urlset>
