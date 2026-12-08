<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use App\Support\ApiWordpress;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Throwable;

/**
 * REST API yang meniru WordPress (/wp-json/wp/v2/...), hanya membaca. Situs lain yang dulu mengambil berita dari
 * API situs berita lama cukup diarahkan ke domain portal ini (atau tidak diubah sama sekali bila domainnya sama).
 *
 * Rute: posts, posts/{id}, categories, categories/{id}, tags (selalu kosong), media, media/{id}, users, users/{id},
 * serta indeks /wp-json dan /wp-json/wp/v2. Bentuk datanya disusun App\Support\ApiWordpress.
 *
 * Yang ditiru dari WordPress: parameter daftar (page, per_page, offset, search, search_columns, after, before,
 * modified_after, modified_before, author, author_exclude, include, exclude, slug, categories,
 * categories_exclude, tags, sticky, order, orderby), _fields (termasuk bentuk bersarang), _embed, header
 * X-WP-Total, X-WP-TotalPages, dan Link, serta bentuk galat {code, message, data: {status}}; halaman di luar
 * jumlah yang ada dijawab 400 rest_post_invalid_page_number.
 */
class ApiWordpressController extends Controller
{
    /** Lama jawaban boleh disimpan peramban atau CDN, dalam detik. */
    private const UMUR_CACHE = 60;

    private const MAKS_PER_HALAMAN = 100;

    /** @var array<string, string> kolom urut berita yang langsung berupa kolom tabel */
    private const URUT_POS = [
        'date' => 'posts.created_at',
        'modified' => 'posts.updated_at',
        'title' => 'posts.title',
        'slug' => 'posts.slug',
        'author' => 'posts.user_id',
        'relevance' => 'posts.created_at',
        'parent' => 'posts.created_at',
    ];

    public function __construct()
    {
        ApiWordpress::mulai();
    }

    /* ----------------------------------------------------------------------------------------------------------
     | Indeks
     * ---------------------------------------------------------------------------------------------------------- */

    public function indeks(): JsonResponse
    {
        $zona = (string) config('app.timezone');

        return $this->jawab([
            'name' => config('app.name'),
            'description' => config('app.description'),
            'url' => url('/'),
            'home' => url('/'),
            'gmt_offset' => now()->utcOffset() / 60,
            'timezone_string' => $zona,
            'namespaces' => [ApiWordpress::RUANG],
            'authentication' => [],
            'routes' => $this->daftarRute(true),
            '_links' => ['help' => [['href' => 'https://developer.wordpress.org/rest-api/']]],
        ]);
    }

    public function ruang(): JsonResponse
    {
        return $this->jawab([
            'namespace' => ApiWordpress::RUANG,
            'routes' => $this->daftarRute(false),
            '_links' => ['up' => [['href' => url(ApiWordpress::AWALAN).'/']]],
        ]);
    }

    /** @return array<string, array<string, mixed>> */
    private function daftarRute(bool $denganAkar): array
    {
        $ruang = '/'.ApiWordpress::RUANG;
        $jalur = [
            ...($denganAkar ? ['/'] : []),
            $ruang,
            $ruang.'/posts', $ruang.'/posts/(?P<id>[\d]+)',
            $ruang.'/categories', $ruang.'/categories/(?P<id>[\d]+)',
            $ruang.'/tags', $ruang.'/tags/(?P<id>[\d]+)',
            $ruang.'/media', $ruang.'/media/(?P<id>[\d]+)',
            $ruang.'/users', $ruang.'/users/(?P<id>[\d]+)',
        ];

        return collect($jalur)->mapWithKeys(fn (string $rute) => [$rute => [
            'namespace' => $rute === '/' ? '' : ApiWordpress::RUANG,
            'methods' => ['GET'],
            'endpoints' => [['methods' => ['GET'], 'args' => []]],
            ...(str_contains($rute, '(?P')
                ? []
                : ['_links' => ['self' => [['href' => url(ApiWordpress::AWALAN.($rute === '/' ? '' : $rute))]]]]),
        ]])->all();
    }

    /* ----------------------------------------------------------------------------------------------------------
     | Berita
     * ---------------------------------------------------------------------------------------------------------- */

    public function posts(Request $request): JsonResponse
    {
        [$halaman, $perHalaman, $lewati] = $this->halaman($request);
        $arah = $this->arah($request, 'desc');
        $urut = $this->pilihan($request, 'orderby', 'date', [...array_keys(self::URUT_POS), 'id', 'include', 'include_slugs']);

        $query = Post::query()->with(['categories:id,name,slug', 'user:id,name']);
        $this->saringPos($query, $request);

        $total = (clone $query)->count();
        $this->periksaHalaman($halaman, $perHalaman, $total, 'rest_post_invalid_page_number');

        $dipilih = ApiWordpress::daftarBilangan($request->query('include'));
        $slug = ApiWordpress::daftarTeks($request->query('slug'));

        match (true) {
            $urut === 'id' => $query->orderByRaw(ApiWordpress::sqlIdPos().' '.$arah),
            in_array($urut, ['include', 'include_slugs'], true) => $query->orderBy('posts.created_at', 'desc'),
            default => $query->orderBy(self::URUT_POS[$urut], $arah),
        };

        $posts = $query->orderBy('posts.id', $arah)->offset($lewati)->limit($perHalaman)->get();

        if ($urut === 'include' && $dipilih !== []) {
            $posts = $posts->sortBy(fn (Post $post) => array_search(ApiWordpress::idPos($post), $dipilih, true))->values();
        } elseif ($urut === 'include_slugs' && $slug !== []) {
            $posts = $posts->sortBy(fn (Post $post) => array_search($post->slug, $slug, true))->values();
        }

        $fields = $this->fields($request);
        $embed = $this->embed($request, $fields);

        return $this->jawabDaftar(
            $request,
            $posts->map(fn (Post $post) => ApiWordpress::pos($post, $fields, $embed))->all(),
            $total,
            $perHalaman,
            $halaman,
        );
    }

    public function post(Request $request, string $id): JsonResponse
    {
        $post = strlen($id) <= 12 ? ApiWordpress::cariPos((int) $id) : null;

        if ($post === null) {
            return $this->galat('rest_post_invalid_id', 'Invalid post ID.', 404);
        }

        $post->load(['categories:id,name,slug', 'user:id,name']);
        $fields = $this->fields($request);

        return $this->jawab(ApiWordpress::pos($post, $fields, $this->embed($request, $fields)));
    }

    /** @param  Builder<Post>  $query */
    private function saringPos(Builder $query, Request $request): void
    {
        $cari = trim((string) $this->teks($request, 'search'));

        if ($cari !== '') {
            $kolom = $this->kolomCari($request);

            foreach ($this->istilah($cari) as $istilah) {
                $like = '%'.addcslashes($istilah, '%_\\').'%';
                $query->where(function (Builder $q) use ($kolom, $like) {
                    foreach ($kolom as $nama) {
                        $q->orWhere($nama, 'like', $like);
                    }
                });
            }
        }

        $batasWaktu = [
            'after' => ['posts.created_at', '>'],
            'before' => ['posts.created_at', '<'],
            'modified_after' => ['posts.updated_at', '>'],
            'modified_before' => ['posts.updated_at', '<'],
        ];

        foreach ($batasWaktu as $param => [$kolom, $banding]) {
            $nilai = $this->teks($request, $param);

            if ($nilai !== null && $nilai !== '') {
                $query->where($kolom, $banding, $this->tanggal($param, $nilai));
            }
        }

        if ($penulis = ApiWordpress::daftarBilangan($request->query('author'))) {
            $query->whereIn('posts.user_id', $penulis);
        }

        if ($bukanPenulis = ApiWordpress::daftarBilangan($request->query('author_exclude'))) {
            $query->where(fn (Builder $q) => $q->whereNotIn('posts.user_id', $bukanPenulis)->orWhereNull('posts.user_id'));
        }

        if ($request->query->has('include') && filled($request->query('include'))) {
            ApiWordpress::batasiId($query, ApiWordpress::daftarBilangan($request->query('include')));
        }

        if ($kecuali = ApiWordpress::daftarBilangan($request->query('exclude'))) {
            ApiWordpress::batasiId($query, $kecuali, kecuali: true);
        }

        if ($slug = ApiWordpress::daftarTeks($request->query('slug'))) {
            $query->whereIn('posts.slug', $slug);
        }

        if ($kategori = ApiWordpress::daftarBilangan($request->query('categories'))) {
            $query->whereHas('categories', fn (Builder $q) => $q->whereIn('categories.id', $kategori));
        }

        if ($bukanKategori = ApiWordpress::daftarBilangan($request->query('categories_exclude'))) {
            $query->whereDoesntHave('categories', fn (Builder $q) => $q->whereIn('categories.id', $bukanKategori));
        }

        // Portal ini tidak punya tag dan berita tersemat: menyaring menurut keduanya tidak menghasilkan apa pun.
        $bertag = ApiWordpress::daftarBilangan($request->query('tags')) !== [];
        $tersemat = $request->query->has('sticky') && filter_var($request->query('sticky'), FILTER_VALIDATE_BOOLEAN);

        if ($bertag || $tersemat) {
            $query->whereRaw('1 = 0');
        }
    }

    /** @return list<string> kolom tabel yang dicari menurut search_columns (bawaan: judul dan isi) */
    private function kolomCari(Request $request): array
    {
        $peta = ['post_title' => 'posts.title', 'post_content' => 'posts.content', 'post_excerpt' => 'posts.content'];
        $kolom = [];

        foreach (ApiWordpress::daftarTeks($request->query('search_columns')) as $nama) {
            if (! isset($peta[$nama])) {
                $this->parameterSalah('search_columns', 'search_columns[0] is not one of post_title, post_content, and post_excerpt.');
            }

            $kolom[] = $peta[$nama];
        }

        return array_values(array_unique($kolom)) ?: ['posts.title', 'posts.content'];
    }

    /**
     * Pecah kata pencarian seperti WordPress: tiap kata harus ada, frasa dalam tanda kutip dicari utuh; lebih dari
     * sembilan kata dicari sebagai satu kalimat.
     *
     * @return list<string>
     */
    private function istilah(string $cari): array
    {
        $cari = mb_substr($cari, 0, 200);
        preg_match_all('/".*?("|$)|((?<=[\t ",+])|^)[^\t ",+]+/u', $cari, $cocok);

        $istilah = array_values(array_filter(
            array_map(fn (string $kata) => trim($kata, "\"' \t"), $cocok[0] ?? []),
            fn (string $kata) => $kata !== '',
        ));

        return $istilah === [] || count($istilah) > 9 ? [$cari] : $istilah;
    }

    /* ----------------------------------------------------------------------------------------------------------
     | Kategori dan tag
     * ---------------------------------------------------------------------------------------------------------- */

    public function categories(Request $request): JsonResponse
    {
        [$halaman, $perHalaman, $lewati] = $this->halaman($request);
        $arah = $this->arah($request, 'asc');
        $urut = $this->pilihan($request, 'orderby', 'name', ['id', 'include', 'name', 'slug', 'include_slugs', 'term_group', 'description', 'count']);

        $query = Category::query()->withCount('posts');

        if (($cari = trim((string) $this->teks($request, 'search'))) !== '') {
            $query->where('categories.name', 'like', '%'.addcslashes($cari, '%_\\').'%');
        }

        if ($dipilih = ApiWordpress::daftarBilangan($request->query('include'))) {
            $query->whereIn('categories.id', $dipilih);
        }

        if ($kecuali = ApiWordpress::daftarBilangan($request->query('exclude'))) {
            $query->whereNotIn('categories.id', $kecuali);
        }

        if ($slug = ApiWordpress::daftarTeks($request->query('slug'))) {
            $query->whereIn('categories.slug', $slug);
        }

        if ($request->query->has('post') && filled($request->query('post'))) {
            $post = ApiWordpress::cariPos((int) $request->query('post'));
            $query->whereIn('categories.id', $post ? $post->categories()->pluck('categories.id') : []);
        }

        if (filter_var($request->query('hide_empty'), FILTER_VALIDATE_BOOLEAN)) {
            $query->whereHas('posts');
        }

        // Kategori di portal ini tidak bertingkat: semuanya di tingkat teratas (parent 0).
        if ($request->query->has('parent') && (int) $request->query('parent') !== 0) {
            $query->whereRaw('1 = 0');
        }

        $total = (clone $query)->count();
        $this->periksaHalaman($halaman, $perHalaman, $total, 'rest_term_invalid_page_number');

        $kolom = match ($urut) {
            'id', 'include' => 'categories.id',
            'slug', 'include_slugs' => 'categories.slug',
            'count' => 'posts_count',
            default => 'categories.name',
        };

        $kategori = $query->orderBy($kolom, $arah)->orderBy('categories.id')->offset($lewati)->limit($perHalaman)->get();
        $fields = $this->fields($request);

        return $this->jawabDaftar(
            $request,
            $kategori->map(fn (Category $k) => ApiWordpress::kategori($k, $fields))->all(),
            $total,
            $perHalaman,
            $halaman,
        );
    }

    public function category(Request $request, string $id): JsonResponse
    {
        $kategori = strlen($id) <= 12 ? Category::query()->withCount('posts')->find((int) $id) : null;

        return $kategori
            ? $this->jawab(ApiWordpress::kategori($kategori, $this->fields($request)))
            : $this->galat('rest_term_invalid', 'Term does not exist.', 404);
    }

    /** Portal ini tidak memakai tag: daftarnya selalu kosong, supaya pemanggil yang memintanya tidak gagal. */
    public function tags(Request $request): JsonResponse
    {
        [$halaman, $perHalaman] = $this->halaman($request);

        return $this->jawabDaftar($request, [], 0, $perHalaman, $halaman);
    }

    public function tag(): JsonResponse
    {
        return $this->galat('rest_term_invalid', 'Term does not exist.', 404);
    }

    /* ----------------------------------------------------------------------------------------------------------
     | Media (sampul berita)
     * ---------------------------------------------------------------------------------------------------------- */

    public function media(Request $request): JsonResponse
    {
        [$halaman, $perHalaman, $lewati] = $this->halaman($request);
        $arah = $this->arah($request, 'desc');
        $urut = $this->pilihan($request, 'orderby', 'date', ['date', 'id', 'include', 'modified', 'title', 'slug', 'author', 'relevance', 'parent']);

        $query = $this->beritaBersampul();

        if (($cari = trim((string) $this->teks($request, 'search'))) !== '') {
            $query->where('posts.title', 'like', '%'.addcslashes($cari, '%_\\').'%');
        }

        if ($request->query->has('parent') && filled($request->query('parent'))) {
            ApiWordpress::batasiId($query, ApiWordpress::daftarBilangan($request->query('parent')));
        }

        if ($request->query->has('include') && filled($request->query('include'))) {
            $query->whereIn('posts.id', $this->idLokalMedia($request->query('include')));
        }

        if ($kecuali = $this->idLokalMedia($request->query('exclude'))) {
            $query->whereNotIn('posts.id', $kecuali);
        }

        if ($penulis = ApiWordpress::daftarBilangan($request->query('author'))) {
            $query->whereIn('posts.user_id', $penulis);
        }

        $jenis = $this->teks($request, 'media_type');

        if ($jenis !== null && $jenis !== '' && $jenis !== 'image') {
            $query->whereRaw('1 = 0');
        }

        $total = (clone $query)->count();
        $this->periksaHalaman($halaman, $perHalaman, $total, 'rest_post_invalid_page_number');

        $kolom = match ($urut) {
            'id', 'include' => 'posts.id',
            'modified' => 'posts.updated_at',
            'title' => 'posts.title',
            'slug' => 'posts.slug',
            'author' => 'posts.user_id',
            default => 'posts.created_at',
        };

        $posts = $query->orderBy($kolom, $arah)->orderBy('posts.id', $arah)->offset($lewati)->limit($perHalaman)->get();
        $fields = $this->fields($request);

        return $this->jawabDaftar(
            $request,
            $posts->map(fn (Post $post) => ApiWordpress::media($post, $fields))->all(),
            $total,
            $perHalaman,
            $halaman,
        );
    }

    public function mediaItem(Request $request, string $id): JsonResponse
    {
        $lokal = strlen($id) <= 12 ? (int) $id - ApiWordpress::GESER_MEDIA : 0;
        $post = $lokal > 0 ? $this->beritaBersampul()->find($lokal) : null;

        return $post
            ? $this->jawab(ApiWordpress::media($post, $this->fields($request)))
            : $this->galat('rest_post_invalid_id', 'Invalid post ID.', 404);
    }

    /** @return Builder<Post> */
    private function beritaBersampul(): Builder
    {
        return Post::query()->whereNotNull('posts.image')->where('posts.image', '!=', '');
    }

    /** @return list<int> id lokal berita dari daftar ID media */
    private function idLokalMedia(mixed $nilai): array
    {
        return array_values(array_filter(
            array_map(fn (int $id) => $id - ApiWordpress::GESER_MEDIA, ApiWordpress::daftarBilangan($nilai)),
            fn (int $id) => $id > 0,
        ));
    }

    /* ----------------------------------------------------------------------------------------------------------
     | Penulis
     * ---------------------------------------------------------------------------------------------------------- */

    /** Hanya penulis yang punya berita terbit, dan hanya nama tampilannya (lihat ApiWordpress::penulis). */
    public function users(Request $request): JsonResponse
    {
        [$halaman, $perHalaman, $lewati] = $this->halaman($request);
        $arah = $this->arah($request, 'asc');
        $urut = $this->pilihan($request, 'orderby', 'name', ['id', 'include', 'name', 'registered_date', 'slug', 'include_slugs', 'email', 'url']);

        $query = User::query()->whereHas('posts');

        if (($cari = trim((string) $this->teks($request, 'search'))) !== '') {
            $query->where('users.name', 'like', '%'.addcslashes($cari, '%_\\').'%');
        }

        if ($dipilih = ApiWordpress::daftarBilangan($request->query('include'))) {
            $query->whereIn('users.id', $dipilih);
        }

        if ($kecuali = ApiWordpress::daftarBilangan($request->query('exclude'))) {
            $query->whereNotIn('users.id', $kecuali);
        }

        $penulis = $query
            ->orderBy(in_array($urut, ['id', 'include', 'registered_date'], true) ? 'users.id' : 'users.name', $arah)
            ->orderBy('users.id')
            ->get(['id', 'name']);

        // Slug penulis diturunkan dari nama, jadi disaring setelah diambil; jumlah penulis sedikit.
        if ($slug = ApiWordpress::daftarTeks($request->query('slug'))) {
            $penulis = $penulis->filter(fn (User $user) => in_array(Str::slug($user->name), $slug, true))->values();
        }

        $total = $penulis->count();
        $this->periksaHalaman($halaman, $perHalaman, $total, 'rest_user_invalid_page_number');
        $fields = $this->fields($request);

        return $this->jawabDaftar(
            $request,
            $penulis->slice($lewati, $perHalaman)->map(fn (User $user) => ApiWordpress::penulis($user, fields: $fields))->values()->all(),
            $total,
            $perHalaman,
            $halaman,
        );
    }

    public function user(Request $request, string $id): JsonResponse
    {
        $user = strlen($id) <= 12 ? User::query()->whereHas('posts')->find((int) $id, ['id', 'name']) : null;

        return $user
            ? $this->jawab(ApiWordpress::penulis($user, fields: $this->fields($request)))
            : $this->galat('rest_user_invalid_id', 'Invalid user ID.', 404);
    }

    /* ----------------------------------------------------------------------------------------------------------
     | Rute yang tidak ada
     * ---------------------------------------------------------------------------------------------------------- */

    public function tidakAda(): JsonResponse
    {
        return $this->galat('rest_no_route', 'No route was found matching the URL and request method.', 404);
    }

    /* ----------------------------------------------------------------------------------------------------------
     | Parameter
     * ---------------------------------------------------------------------------------------------------------- */

    /** Nilai parameter berupa teks; bentuk array (?search[]=x) diperlakukan kosong. */
    private function teks(Request $request, string $nama): ?string
    {
        $nilai = $request->query($nama);

        return is_scalar($nilai) ? (string) $nilai : null;
    }

    /** @return array{0: int, 1: int, 2: int} halaman, jumlah per halaman, dan jumlah yang dilewati */
    private function halaman(Request $request): array
    {
        $perHalaman = $this->bilangan($request, 'per_page', 10);
        $halaman = $this->bilangan($request, 'page', 1);

        if ($perHalaman < 1 || $perHalaman > self::MAKS_PER_HALAMAN) {
            $this->parameterSalah('per_page', 'per_page must be between 1 (inclusive) and '.self::MAKS_PER_HALAMAN.' (inclusive)');
        }

        if ($halaman < 1) {
            $this->parameterSalah('page', 'page must be greater than or equal to 1');
        }

        $lewati = $request->query->has('offset') && filled($request->query('offset'))
            ? max(0, $this->bilangan($request, 'offset', 0))
            : ($halaman - 1) * $perHalaman;

        return [$halaman, $perHalaman, $lewati];
    }

    private function bilangan(Request $request, string $nama, int $bawaan): int
    {
        $nilai = $request->query($nama);

        if ($nilai === null || $nilai === '') {
            return $bawaan;
        }

        if (! is_scalar($nilai) || ! preg_match('/^-?\d{1,9}$/', trim((string) $nilai))) {
            $this->parameterSalah($nama, $nama.' is not of type integer.');
        }

        return (int) $nilai;
    }

    private function arah(Request $request, string $bawaan): string
    {
        return $this->pilihan($request, 'order', $bawaan, ['asc', 'desc']);
    }

    /** @param  list<string>  $pilihan */
    private function pilihan(Request $request, string $nama, string $bawaan, array $pilihan): string
    {
        $nilai = $this->teks($request, $nama);

        if ($nilai === null || $nilai === '') {
            return $bawaan;
        }

        if (! in_array($nilai, $pilihan, true)) {
            $this->parameterSalah($nama, $nama.' is not one of '.implode(', ', $pilihan).'.');
        }

        return $nilai;
    }

    private function tanggal(string $nama, string $nilai): Carbon
    {
        try {
            return Carbon::parse($nilai)->setTimezone(config('app.timezone'));
        } catch (Throwable) {
            $this->parameterSalah($nama, 'Invalid date.');
        }
    }

    /** @return list<string>|null isi _fields; null bila tidak diminta */
    private function fields(Request $request): ?array
    {
        $fields = ApiWordpress::daftarTeks($request->query('_fields'));

        return $fields === [] ? null : $fields;
    }

    /**
     * Rel yang disertakan di _embedded: null tanpa _embed, [] untuk semua (_embed, _embed=1, _embed=true), atau
     * daftar rel (_embed=wp:featuredmedia,wp:term). Bila _fields dipakai, _embedded harus ikut disebut.
     *
     * @param  list<string>|null  $fields
     * @return list<string>|null
     */
    private function embed(Request $request, ?array $fields): ?array
    {
        if (! $request->query->has('_embed')) {
            return null;
        }

        if ($fields !== null && ! collect($fields)->contains(fn (string $f) => $f === '_embedded' || str_starts_with($f, '_embedded.'))) {
            return null;
        }

        $rel = ApiWordpress::daftarTeks($request->query('_embed'));

        return array_values(array_filter($rel, fn (string $r) => ! in_array(strtolower($r), ['1', 'true'], true)));
    }

    /* ----------------------------------------------------------------------------------------------------------
     | Jawaban
     * ---------------------------------------------------------------------------------------------------------- */

    private function periksaHalaman(int $halaman, int $perHalaman, int $total, string $kode): void
    {
        if ($total > 0 && $halaman > (int) ceil($total / $perHalaman)) {
            abort($this->galat($kode, 'The page number requested is larger than the number of pages available.', 400));
        }
    }

    /** @param  array<int, mixed>  $data */
    private function jawabDaftar(Request $request, array $data, int $total, int $perHalaman, int $halaman): JsonResponse
    {
        $halamanTotal = (int) ceil($total / $perHalaman);
        $tautan = [];
        $alamat = fn (int $ke) => $request->url().'?'.Arr::query([...$request->query->all(), 'page' => $ke]);

        if ($halaman > 1) {
            $tautan[] = '<'.$alamat(min($halaman - 1, max(1, $halamanTotal))).'>; rel="prev"';
        }

        if ($halaman < $halamanTotal) {
            $tautan[] = '<'.$alamat($halaman + 1).'>; rel="next"';
        }

        return $this->jawab($data, [
            'X-WP-Total' => (string) $total,
            'X-WP-TotalPages' => (string) $halamanTotal,
            ...($tautan ? ['Link' => implode(', ', $tautan)] : []),
        ]);
    }

    /**
     * @param  array<mixed>  $data
     * @param  array<string, string>  $header
     */
    private function jawab(array $data, array $header = [], int $status = 200): JsonResponse
    {
        return response()->json($data, $status, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'X-Robots-Tag' => 'noindex',
            'Allow' => 'GET',
            'Access-Control-Allow-Origin' => '*',
            'Access-Control-Expose-Headers' => 'X-WP-Total, X-WP-TotalPages, Link',
            'Cache-Control' => $status === 200 ? 'public, max-age='.self::UMUR_CACHE : 'no-cache, private',
            ...$header,
        ], JSON_INVALID_UTF8_SUBSTITUTE);
    }

    /** @param  array<string, mixed>  $rincian */
    private function galat(string $kode, string $pesan, int $status, array $rincian = []): JsonResponse
    {
        return $this->jawab(['code' => $kode, 'message' => $pesan, 'data' => ['status' => $status, ...$rincian]], [], $status);
    }

    /** Galat parameter seperti WordPress: 400 rest_invalid_param dengan rincian per parameter. */
    private function parameterSalah(string $nama, string $pesan): never
    {
        abort($this->galat('rest_invalid_param', 'Invalid parameter(s): '.$nama, 400, [
            'params' => [$nama => $pesan],
            'details' => [$nama => ['code' => 'rest_invalid_param', 'message' => $pesan, 'data' => null]],
        ]));
    }
}
