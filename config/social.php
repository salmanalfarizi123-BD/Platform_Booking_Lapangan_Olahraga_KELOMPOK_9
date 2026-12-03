<?php

/*
 * Kredensial login sosial. Tombol hanya muncul bila client_id terisi di .env.
 * Redirect URI dibentuk otomatis dari route: {APP_URL}/auth/{provider}/callback
 */
return [
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
    ],
];
