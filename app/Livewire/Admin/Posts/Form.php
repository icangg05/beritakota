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

    public string $publishedAt = '';

    public ?int $userId = null;

    /** Gambar yang diunggah dari dalam editor. */
    public $editorImage = null;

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
            $this->publishedAt = $post->created_at->format('Y-m-d\TH:i');
            $this->userId = $post->user_id;
            // Jangan ubah slug berita yang sudah terbit: link lama (dan SEO) bisa rusak.
            $this->slugLocked = true;

            return;
        }

        $this->authorize('create', Post::class);

        $this->publishedAt = now()->format('Y-m-d\TH:i');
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
        $this->validate(['editorImage' => ['required', ...$this->imageRules()]]);

        $path = $this->storeImage($this->editorImage, 'images/content', 'editorImage');
        $this->reset('editorImage');

        // URL relatif agar tetap benar walau domain (APP_URL) berubah.
        return '/storage/'.$path;
    }

    public function save(ContentSanitizer $sanitizer): void
    {
        $post = $this->post ?? new Post;

        $post->exists
            ? $this->authorize('update', $post)
            : $this->authorize('create', Post::class);

        $canAssignAuthor = Gate::allows('assignAuthor', Post::class);

        $this->slug = Str::slug($this->slug);
        $content = $sanitizer->sanitize($this->content);

        $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', Rule::unique('posts', 'slug')->ignore($post->id)],
            'content' => ['required', 'string', function (string $attribute, mixed $value, Closure $fail) use ($content) {
                if (! $this->hasVisibleContent($content)) {
                    $fail('Isi berita wajib diisi.');
                }
            }],
            'categoryIds' => ['array'],
            'categoryIds.*' => ['integer', 'exists:categories,id'],
            'image' => ['nullable', ...$this->imageRules()],
            'publishedAt' => ['required', 'date'],
            'userId' => [Rule::requiredIf($canAssignAuthor), 'nullable', 'integer', 'exists:users,id'],
        ]);

        $post->fill([
            'title' => Str::ucfirst(trim($this->title)),
            'slug' => $this->slug,
            'content' => $content,
            'created_at' => Carbon::parse($this->publishedAt),
            'user_id' => $canAssignAuthor ? $this->userId : ($post->user_id ?? auth()->id()),
        ]);

        if ($this->image) {
            $post->image = $this->storeImage($this->image, 'images', 'image');
        } elseif ($this->removeImage) {
            $post->image = null;
        }

        $post->save();
        $post->categories()->sync(array_map('intval', $this->categoryIds));

        session()->flash('status', 'Berita berhasil disimpan.');

        $this->redirectRoute('admin.posts.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.admin.posts.form', [
            'maksGambarMb' => PengaturanUnggah::gambarMb(),
            'kompresAktif' => PengaturanUnggah::kompres()['aktif'],
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'authors' => Gate::allows('assignAuthor', Post::class)
                ? User::orderBy('name')->get(['id', 'name'])
                : collect(),
        ])->title($this->post ? 'Sunting berita' : 'Tulis berita');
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

        while (Post::where('slug', $slug)->when($this->post, fn ($q) => $q->whereKeyNot($this->post->id))->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }

    /**
     * Simpan gambar ke disk public: WebP terkompres bila bisa, berkas asli bila tidak. Penulisan yang gagal
     * (disk public tidak melempar galat) dihentikan dengan pesan di isian unggahnya agar data tidak merujuk
     * berkas yang tidak ada.
     */
    private function storeImage(UploadedFile $file, string $folder, string $field): string
    {
        $disk = Storage::disk('public');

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
