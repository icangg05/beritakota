<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
  xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
  <url>
    <loc>{{ route('home') }}</loc>
    <lastmod>{{ ($posts->first()?->created_at ?? now())->toAtomString() }}</lastmod>
  </url>
  @foreach ($categories as $category)
    <url>
      <loc>{{ $category->url() }}</loc>
      @if ($category->updated_at)
        <lastmod>{{ $category->updated_at->toAtomString() }}</lastmod>
      @endif
    </url>
  @endforeach
  @foreach ($posts as $post)
    <url>
      <loc>{{ $post->url() }}</loc>
      <lastmod>{{ ($post->updated_at ?? $post->created_at)->toAtomString() }}</lastmod>
      @if ($post->hasImage())
        <image:image>
          <image:loc>{{ $post->imageUrl() }}</image:loc>
        </image:image>
      @endif
    </url>
  @endforeach
</urlset>
