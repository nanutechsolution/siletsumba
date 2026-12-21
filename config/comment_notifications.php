<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Penerima notifikasi moderasi komentar
    |--------------------------------------------------------------------------
    |
    | Role Spatie yang boleh melihat notifikasi redaksi dan menerima
    | notifikasi eksternal. Writer tidak termasuk.
    |
    */
    'roles' => ['admin', 'editor', 'super-admin'],

    /*
    |--------------------------------------------------------------------------
    | Queue notifikasi eksternal
    |--------------------------------------------------------------------------
    |
    | Job pengiriman WhatsApp/email selalu masuk queue (bukan request publik).
    | Jalankan worker untuk queue ini:
    | php artisan queue:work --queue=notifications,default
    |
    */
    'queue' => env('COMMENT_NOTIFICATION_QUEUE', 'notifications'),

    'whatsapp' => [
        'enabled' => (bool) env('COMMENT_NOTIFICATION_WHATSAPP', true),
    ],

    'email' => [
        'enabled' => (bool) env('COMMENT_NOTIFICATION_EMAIL', true),
    ],

];
