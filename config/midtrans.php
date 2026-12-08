<?php

return [
    'server_key'    => env('MIDTRANS_SERVER_KEY'),
    'client_key'    => env('MIDTRANS_CLIENT_KEY'),
    'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
    'booking_fee'   => (int) env('BOOKING_FEE', 5000000),   // tanda jadi pembelian mobil (Rp)
    'expiry_hours'  => (int) env('MIDTRANS_EXPIRY_HOURS', 24),

    'auto_paid' => env('MIDTRANS_AUTO_PAID', false),
];