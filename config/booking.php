<?php

return [
    // Lama slot ditahan sebelum pembayaran (menit)
    'hold_minutes' => (int) env('BOOKING_HOLD_MINUTES', 15),
    // Jangkauan layanan: 1 kota saja
    'city' => 'Surabaya',
    'max_hours' => 4,
    'max_advance_days' => 30,
    'commission_percent' => (int) env('PLATFORM_COMMISSION', 10),
    'dp_percent' => 30,

    // [jam sebelum main, persen refund] - urut dari terbesar
    'refund_tiers' => [[24, 100], [6, 50]],
    'min_reschedule_hours' => 6,

    // fake = simulasi pembayaran tanpa akun Midtrans, midtrans = Snap sandbox/production
    'payment_driver' => env('PAYMENT_DRIVER', 'fake'),
    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'client_key' => env('MIDTRANS_CLIENT_KEY'),
        'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
    ],
];
