<?php

return [
    'kredit_rate'   => (float) env('KREDIT_RATE', 0.065), // bunga flat per tahun
    'tenors'        => [12, 24, 36, 48, 60],
    'service_types' => ['Servis berkala', 'Ganti oli', 'Tune up', 'Rem & kaki-kaki', 'AC', 'Perbaikan umum'],
    'slots'         => ['08:00', '09:00', '10:00', '11:00', '13:00', '14:00', '15:00', '16:00'],
    'slot_capacity' => 3,

    // WhatsApp: cloud (Business API Meta) | gateway | log
    'wa_driver'        => env('WA_DRIVER', env('WA_TOKEN') ? 'gateway' : 'log'),
    'wa_token'         => env('WA_TOKEN'),
    'wa_url'           => env('WA_URL', 'https://api.fonnte.com/send'),
    'wa_phone_id'      => env('WA_PHONE_ID'),
    'wa_cloud_version' => env('WA_CLOUD_VERSION', 'v25.0'),
    'wa_admin_number'  => env('WA_ADMIN_NUMBER'),
    'wa_template'      => env('WA_TEMPLATE'),
    'wa_lang'          => env('WA_TEMPLATE_LANG', 'id'),
];
