<?php

use App\Support\PengaturanUnggah;

/*
| Hanya kunci yang diubah dari bawaan Livewire (sisanya digabung otomatis dari vendor). Batas unggahan sementara
| disamakan dengan plafon pengaturan unggahan di /admin/pengaturan (App\Support\PengaturanUnggah::PLAFON_BERKAS_MB);
| batas sebenarnya per unggahan diatur admin di sana. Menaikkan plafon juga perlu upload_max_filesize/post_max_size
| di docker/php.ini.
*/

return [
    'temporary_file_upload' => [
        'disk' => env('LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK'),
        'rules' => ['required', 'file', 'max:'.(PengaturanUnggah::PLAFON_BERKAS_MB * 1024)],
        'directory' => null,
        'middleware' => null,
        'preview_mimes' => [
            'png', 'gif', 'bmp', 'svg', 'wav', 'mp4',
            'mov', 'avi', 'wmv', 'mp3', 'm4a',
            'jpg', 'jpeg', 'mpga', 'webp', 'wma',
        ],
        'max_upload_time' => 5,
        'cleanup' => true,
    ],
];
