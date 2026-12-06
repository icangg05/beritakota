/**
 * Editor isi berita berbasis TipTap 3 untuk komponen Livewire.
 * Isi HTML disinkronkan ke properti `content` milik komponen.
 *
 * Instance editor sengaja disimpan di luar objek reaktif Alpine,
 * karena Proxy Alpine merusak internal ProseMirror.
 */
export default function richEditor({ placeholder = 'Tulis isi berita di sini...' } = {}) {
    let editor = null;

    return {
        ready: false,
        uploading: false,
        // Dinaikkan setiap transaksi agar status tombol toolbar ikut diperbarui.
        tick: 0,

        async init() {
            const [{ Editor }, { StarterKit }, { Image }, { Youtube }, { TextAlign }, { Placeholder }] =
                await Promise.all([
                    import('@tiptap/core'),
                    import('@tiptap/starter-kit'),
                    import('@tiptap/extension-image'),
                    import('@tiptap/extension-youtube'),
                    import('@tiptap/extension-text-align'),
                    import('@tiptap/extensions'),
                ]);

            editor = new Editor({
                element: this.$refs.editor,
                extensions: [
                    StarterKit.configure({
                        heading: { levels: [2, 3, 4] },
                        link: {
                            openOnClick: false,
                            autolink: true,
                            defaultProtocol: 'https',
                            HTMLAttributes: { rel: 'noopener noreferrer', target: '_blank' },
                        },
                    }),
                    Image.configure({ allowBase64: false }),
                    Youtube.configure({ nocookie: true, width: 640, height: 360 }),
                    TextAlign.configure({ types: ['heading', 'paragraph'] }),
                    Placeholder.configure({ placeholder }),
                ],
                content: this.$wire.content || '',
                editorProps: {
                    attributes: { class: 'tiptap', 'aria-label': 'Isi berita' },
                },
                onUpdate: ({ editor }) => {
                    this.$wire.content = editor.isEmpty ? '' : editor.getHTML();
                    // Perubahan lewat tombol toolbar tidak memicu event input bawaan; kabari penjaga perubahan form.
                    this.$el.dispatchEvent(new Event('input', { bubbles: true }));
                },
                onTransaction: () => {
                    this.tick++;
                },
            });

            this.ready = true;
        },

        destroy() {
            editor?.destroy();
            editor = null;
        },

        isActive(name, attrs = {}) {
            this.tick;
            return editor ? editor.isActive(name, attrs) : false;
        },

        isAligned(align) {
            this.tick;
            return editor ? editor.isActive({ textAlign: align }) : false;
        },

        run(command, ...args) {
            if (!editor) return;
            editor.chain().focus()[command](...args).run();
        },

        setLink() {
            if (!editor) return;
            const previous = editor.getAttributes('link').href || '';
            const url = window.prompt('Masukkan URL tautan (kosongkan untuk menghapus):', previous);

            if (url === null) return;

            if (url.trim() === '') {
                editor.chain().focus().extendMarkRange('link').unsetLink().run();
                return;
            }

            editor.chain().focus().extendMarkRange('link').setLink({ href: url.trim() }).run();
        },

        addYoutube() {
            if (!editor) return;
            const url = window.prompt('Masukkan URL video YouTube:');

            if (!url) return;

            const ok = editor.chain().focus().setYoutubeVideo({ src: url.trim() }).run();

            if (!ok) {
                window.alert('URL YouTube tidak valid.');
            }
        },

        pickImage() {
            this.$refs.imageInput.click();
        },

        uploadImage(event) {
            const file = event.target.files[0];
            event.target.value = '';

            if (!file || !editor) return;

            this.uploading = true;

            this.$wire.upload(
                'editorImage',
                file,
                async () => {
                    const url = await this.$wire.storeEditorImage();

                    if (url) {
                        editor.chain().focus().setImage({ src: url, alt: '' }).run();
                    }

                    this.uploading = false;
                },
                () => {
                    this.uploading = false;
                    window.alert('Gagal mengunggah gambar. Pastikan file berupa gambar (JPG/PNG/WEBP) maksimal 1 MB.');
                },
            );
        },
    };
}
