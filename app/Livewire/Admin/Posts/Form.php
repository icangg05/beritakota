<?php

namespace App\Livewire\Admin\Posts;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use App\Support\ContentSanitizer;
use App\Support\KompresGambar;
use App\Support\NamaBerkas;
use App\Support\PengaturanUnggah;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts::admin')]
class Form extends Component
{
    use WithFileUploads;

    /** Paling banyak gambar dalam satu kali unggah galeri. */
    public const MAKS_GALERI = 30;

    /** Lampiran yang boleh diunggah dari editor. Tanpa HTML, SVG, atau skrip: berkasnya tersaji dari domain portal. */
    public const EKSTENSI_BERKAS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'zip', 'rar'];

    /**
     * Folder lampiran editor di disk public (lampiran hasil impor ada di berkas/impor). Berkasnya disimpan di
     * subfolder tahun dan bulan unggah (NamaBerkas::folder), mis. berkas/2026/03; begitu juga sampul (images) dan
     * gambar isi (images/content).
     */
    public const FOLDER_BERKAS = 'berkas';

    #[Locked]
    public ?Post $post = null;

    public string $title = '';

    public string $slug = '';

    public string $content = '';

    /** @var array<int, int|string> */
    public array $categoryIds = [];

    /** Cover baru (file sementara Livewire). */
    public $image = null;

    public bool $removeImage = false;

    /** Kosong pada berita yang belum terbit berarti "pakai waktu saat diterbitkan". */
    public string $publishedAt = '';

    public ?int $userId = null;

    /** Gambar yang diunggah dari dalam editor. */
    public $editorImage = null;

    /** Gambar-gambar galeri yang diunggah sekaligus dari dalam editor. */
    public array $editorImages = [];

    /** Lampiran (PDF, dokumen, arsip) yang diunggah dari dalam editor. */
    public $editorFile = null;

    /** Slug tidak lagi mengikuti judul setelah diubah manual (atau saat edit). */
    public bool $slugLocked = false;

    public function mount(?Post $post = null): void
    {
        if ($post?->exists) {
            $this->authorize('update', $post);

            $this->post = $post;
            $this->title = $post->title;
            $this->slug = $post->slug;
            $this->content = (string) $post->content;
            $this->categoryIds = $post->categories()->pluck('categories.id')->all();
            $this->publishedAt = $post->auto_date ? '' : $post->created_at->format('Y-m-d\TH:i');
            $this->userId = $post->user_id;
            // Jangan ubah slug berita yang sudah terbit: link lama (dan SEO) bisa rusak.
            $this->slugLocked = true;

            return;
        }

        $this->authorize('create', Post::class);

        $this->userId = auth()->id();
    }

    public function updatedTitle(): void
    {
        if (! $this->slugLocked) {
            $this->slug = $this->uniqueSlug($this->title);
        }
    }

    public function updatedSlug(): void
    {
        $this->slugLocked = true;
        $this->slug = Str::slug($this->slug);
    }

    public function updatedImage(): void
    {
        $this->resetErrorBag('image');
        $this->validateOnly('image', ['image' => $this->imageRules()]);
        $this->removeImage = false;
    }

    /**
     * Simpan gambar dari editor dan kembalikan URL-nya untuk disisipkan ke konten.
     */
    public function storeEditorImage(): ?string
    {
        $this->validate(['editorImage' => ['required', ...$this->imageRules()]], $this->pesanUnggah());

        $path = $this->storeImage($this->editorImage, 'images/content', 'editorImage');
        $this->reset('editorImage');

        // URL relatif agar tetap benar walau domain (APP_URL) berubah.
        return '/storage/'.$path;
    }

    /**
     * Simpan gambar-gambar galeri dari editor dan kembalikan URL-nya, urut seperti dipilih. Satu gambar yang
     * ditolak membatalkan semuanya, supaya galeri tidak tersisip separuh.
     *
     * @return array<int, string>
     */
    public function storeEditorImages(): array
    {
        $this->validate([
            'editorImages' => ['required', 'array', 'max:'.self::MAKS_GALERI],
            'editorImages.*' => $this->imageRules(),
        ], $this->pesanUnggah());

        $urls = array_map(
            fn (UploadedFile $file) => '/storage/'.$this->storeImage($file, 'images/content', 'editorImages'),
            array_values($this->editorImages),
        );
        $this->reset('editorImages');

        return $urls;
    }

    /**
     * Simpan lampiran dari editor: ukurannya mengikuti batas berkas di Pengaturan, jenisnya EKSTENSI_BERKAS.
     * Mengembalikan URL relatif dan teks tautannya, mis. "Jadwal Layanan.pdf (PDF, 1,2 MB)".
     *
     * $nama adalah nama pilihan penulis tanpa ekstensi, dipakai untuk nama berkas di server dan teks tautannya;
     * kosong berarti memakai nama asli berkas. Ekstensinya selalu mengikuti berkas yang diunggah.
     *
     * @return array{url: string, label: string}
     */
    public function storeEditorFile(?string $nama = null): array
    {
        $jenis = implode(',', self::EKSTENSI_BERKAS);

        $this->validate(['editorFile' => [
            'required', 'file', 'extensions:'.$jenis, 'mimes:'.$jenis, 'max:'.PengaturanUnggah::berkasKb(),
        ]], $this->pesanUnggah());

        /** @var UploadedFile $file */
        $file = $this->editorFile;
        $disk = Storage::disk('public');
        $ekstensi = strtolower($file->getClientOriginalExtension());
        $nama = self::namaLampiran($nama, $ekstensi) ?: self::namaLampiran($file->getClientOriginalName(), $ekstensi) ?: 'berkas';
        $folder = NamaBerkas::folder(self::FOLDER_BERKAS);
        $path = $file->storeAs($folder, NamaBerkas::dariAsli($nama.'.'.$ekstensi, $ekstensi, $disk, $folder), 'public');

        if (blank($path) || ! $disk->exists($path)) {
            report(new \RuntimeException("Unggahan \"{$file->getClientOriginalName()}\" gagal ditulis ke {$disk->path($folder)}."));

            throw ValidationException::withMessages([
                'editorFile' => 'Berkas gagal disimpan di server. Hubungi pengelola server.',
            ]);
        }

        $label = sprintf('%s.%s (%s, %s)', $nama, $ekstensi, strtoupper($ekstensi), self::ukuranTeks((int) $disk->size($path)));
        $this->reset('editorFile');

        return ['url' => '/storage/'.$path, 'label' => $label];
    }

    /** Terbitkan (atau simpan perubahan berita yang sudah terbit): dipanggil saat form dikirim. */
    public function save(ContentSanitizer $sanitizer): void
    {
        $this->persist($sanitizer, Post::STATUS_PUBLISHED);
    }

    /** Simpan sebagai draf: tersimpan di panel, belum (atau tidak lagi) tampil di portal. */
    public function saveDraft(ContentSanitizer $sanitizer): void
    {
        $this->persist($sanitizer, Post::STATUS_DRAFT);
    }

    private function persist(ContentSanitizer $sanitizer, string $status): void
    {
        $post = $this->post ?? new Post;

        $post->exists
            ? $this->authorize('update', $post)
            : $this->authorize('create', Post::class);

        $draf = $status === Post::STATUS_DRAFT;
        // null = berita baru yang belum pernah disimpan.
        $sebelumnya = $post->exists ? $post->status : null;
        $canAssignAuthor = Gate::allows('assignAuthor', Post::class);

        $this->slug = Str::slug($this->slug);
        $content = $sanitizer->sanitize($this->content);

        $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', Rule::unique('posts', 'slug')->ignore($post->id)],
            // Draf boleh belum berisi; berita yang diterbitkan wajib punya isi yang terlihat.
            'content' => $draf ? ['nullable', 'string'] : ['required', 'string', function (string $attribute, mixed $value, Closure $fail) use ($content) {
                if (! $this->hasVisibleContent($content)) {
                    $fail('Isi berita wajib diisi.');
                }
            }],
            'categoryIds' => ['array'],
            'categoryIds.*' => ['integer', 'exists:categories,id'],
            'image' => ['nullable', ...$this->imageRules()],
            // Wajib hanya untuk berita yang sudah terbit; draf dan terbitan pertama boleh mengosongkannya.
            'publishedAt' => [$sebelumnya === Post::STATUS_PUBLISHED && ! $draf ? 'required' : 'nullable', 'date'],
            'userId' => [Rule::requiredIf($canAssignAuthor), 'nullable', 'integer', 'exists:users,id'],
        ]);

        // Tanggal terbit yang dikosongkan berarti "saat diterbitkan": draf menyimpan waktu simpannya dan menandainya
        // auto_date, lalu saat terbit tanggal itu diganti waktu sebenarnya. Tanggal yang diisi dipakai apa adanya,
        // sehingga berita yang ditarik menjadi draf tetap bertanggal semula ketika diterbitkan lagi.
        $baruTerbit = ! $draf && $sebelumnya !== Post::STATUS_PUBLISHED;
        $otomatis = blank($this->publishedAt);
        $tanggal = $otomatis ? now() : Carbon::parse($this->publishedAt);

        $post->fill([
            'title' => Str::ucfirst(trim($this->title)),
            'slug' => $this->slug,
            'status' => $status,
            'auto_date' => $draf && $otomatis,
            'content' => $content,
            'created_at' => $tanggal,
            'user_id' => $canAssignAuthor ? $this->userId : ($post->user_id ?? auth()->id()),
        ]);

        if ($this->image) {
            $post->image = $this->storeImage($this->image, 'images', 'image');
        } elseif ($this->removeImage) {
            $post->image = null;
        }

        $post->save();
        $post->categories()->sync(array_map('intval', $this->categoryIds));

        if ($draf) {
            session()->flash('status', $sebelumnya === Post::STATUS_PUBLISHED
                ? 'Berita ditarik menjadi draf dan tidak lagi tampil di portal.'
                : 'Draf disimpan. Berita ini belum tampil di portal.');

            // Tetap di halaman sunting supaya penulisan bisa dilanjutkan.
            $this->redirectRoute('admin.posts.edit', $post->id, navigate: true);

            return;
        }

        session()->flash('status', $baruTerbit ? 'Berita berhasil diterbitkan.' : 'Berita berhasil disimpan.');

        $this->redirectRoute('admin.posts.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.admin.posts.form', [
            'maksGambarMb' => PengaturanUnggah::gambarMb(),
            'maksBerkasMb' => PengaturanUnggah::berkasMb(),
            'kompresAktif' => PengaturanUnggah::kompres()['aktif'],
            // Urut seperti di halaman Kategori (menu utama dulu, lalu menurut posisi), bukan abjad.
            'categories' => Category::query()->urutMenu()->get(['id', 'name']),
            'authors' => Gate::allows('assignAuthor', Post::class)
                ? User::orderBy('name')->get(['id', 'name'])
                : collect(),
        ])->title($this->post ? 'Sunting berita' : 'Tulis berita');
    }

    /**
     * Pesan galat unggahan editor dalam MB (batasnya diatur admin di Pengaturan), bukan kilobyte bawaan validator.
     *
     * @return array<string, string>
     */
    private function pesanUnggah(): array
    {
        $gambar = 'Gambar maksimal berukuran '.PengaturanUnggah::gambarMb().' MB.';
        $jenis = strtoupper(implode(', ', self::EKSTENSI_BERKAS));

        return [
            'editorImage.max' => $gambar,
            'editorImages.*.max' => $gambar,
            'editorImages.max' => 'Galeri paling banyak :max gambar sekali unggah.',
            'editorFile.max' => 'Berkas maksimal berukuran '.PengaturanUnggah::berkasMb().' MB.',
            'editorFile.extensions' => "Jenis berkas itu tidak bisa dilampirkan. Yang diterima: {$jenis}.",
            'editorFile.mimes' => "Isi berkas tidak sesuai jenisnya. Yang diterima: {$jenis}.",
        ];
    }

    /**
     * Nama lampiran tanpa ekstensi, dirapikan seperti NamaBerkas: tanpa folder, tanpa karakter aneh, dan tanpa
     * ekstensi yang ikut terketik (mis. "Jadwal.pdf" untuk berkas PDF menjadi "Jadwal"). Kosong bila tidak tersisa.
     */
    private static function namaLampiran(?string $nama, string $ekstensi): string
    {
        $nama = Str::of(basename(str_replace('\\', '/', (string) $nama)))
            ->squish()
            ->replaceMatches('/\.'.preg_quote($ekstensi, '/').'$/i', '')
            ->replaceMatches('/[^\pL\pN._ -]+/u', '')
            ->squish()
            ->limit(120, '')
            ->trim(' .');

        return $nama->toString();
    }

    /** Ukuran berkas untuk teks tautan lampiran: "850 KB", "1,2 MB". */
    private static function ukuranTeks(int $bita): string
    {
        return $bita >= 1024 * 1024
            ? rtrim(rtrim(number_format($bita / (1024 * 1024), 1, ',', '.'), '0'), ',').' MB'
            : number_format(max(1, (int) round($bita / 1024)), 0, ',', '.').' KB';
    }

    private function hasVisibleContent(string $html): bool
    {
        // Paragraf kosong / &nbsp; saja tidak dihitung sebagai isi; gambar & video dihitung.
        $text = html_entity_decode(strip_tags($html, '<img><iframe>'), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return preg_replace('/[\s\x{00A0}]+/u', '', $text) !== '';
    }

    /** @return array<int, string> */
    private function imageRules(): array
    {
        return ['image', 'mimes:jpg,jpeg,png,webp', 'max:'.PengaturanUnggah::gambarKb()];
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title);

        if ($base === '') {
            return '';
        }

        $slug = $base;
        $counter = 1;

        while (Post::withDrafts()->where('slug', $slug)->when($this->post, fn ($q) => $q->whereKeyNot($this->post->id))->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }

    /**
     * Simpan gambar ke disk public, di subfolder tahun dan bulan unggah dari $folder (mis. images/2026/03): WebP
     * terkompres bila bisa, berkas asli bila tidak. Penulisan yang gagal (disk public tidak melempar galat)
     * dihentikan dengan pesan di isian unggahnya agar data tidak merujuk berkas yang tidak ada.
     */
    private function storeImage(UploadedFile $file, string $folder, string $field): string
    {
        $disk = Storage::disk('public');
        $folder = NamaBerkas::folder($folder);

        $nama = fn (string $ekstensi) => NamaBerkas::dariAsli($file->getClientOriginalName(), $ekstensi, $disk, $folder);

        $path = KompresGambar::simpanWebp($file, $disk, $folder, $nama('webp'))
            ?? $file->storeAs($folder, $nama($file->guessExtension() ?: $file->getClientOriginalExtension()), 'public');

        if (filled($path) && $disk->exists($path)) {
            return $path;
        }

        report(new \RuntimeException("Unggahan \"{$file->getClientOriginalName()}\" gagal ditulis ke {$disk->path($folder)}."));

        throw ValidationException::withMessages([
            $field => 'Gambar gagal disimpan di server. Data belum disimpan; hubungi pengelola server.',
        ]);
    }
}
