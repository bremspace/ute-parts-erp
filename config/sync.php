<?php

return [
    'enabled' => env('SYNC_ENABLED', false),
    'node_role' => env('SYNC_NODE_ROLE', 'primary_store'), // primary_store | cloud_storefront
    'client_mode' => env('SYNC_CLIENT_MODE', false),
    'node_id' => env('SYNC_NODE_ID', 'STORE-01'),
    'remote_url' => env('SYNC_REMOTE_URL', ''),
    // Domain publik untuk link konsumen (OTP, aktivasi, login, pendaftaran).
    // Di client diisi SYNC_PUBLIC_URL=https://uteparts.id; kosong → pakai remote_url/app.url.
    'public_url' => env('SYNC_PUBLIC_URL', ''),
    'api_secret' => env('SYNC_API_SECRET', ''),
    'pull_interval_seconds' => (int) env('SYNC_PULL_INTERVAL_SECONDS', 30),
];
