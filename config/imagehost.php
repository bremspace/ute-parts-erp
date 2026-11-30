<?php

return [
    // Host gambar khusus (img.uteparts.id). Kosong = fitur mati, aplikasi
    // tetap memakai storage lokal seperti sebelumnya.
    'enabled' => env('IMAGE_HOST_ENABLED', false),
    'url' => rtrim((string) env('IMAGE_HOST_URL', 'https://img.uteparts.id'), '/'),
    'token' => (string) env('IMAGE_HOST_TOKEN', ''),
    'timeout' => (int) env('IMAGE_HOST_TIMEOUT', 20),
];
