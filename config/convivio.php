<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Evento
    |--------------------------------------------------------------------------
    */

    'event_name' => env('CONVIVIO_EVENT_NAME', 'Convivio 2026'),

    'event_date' => env('CONVIVIO_EVENT_DATE', '2026-12-18'),

    'invitation_video' => 'video/convivio-18dic2026.mp4',

    /*
    |--------------------------------------------------------------------------
    | Subida de fotos (sin login)
    |--------------------------------------------------------------------------
    |
    | upload_token: si tiene valor, solo se puede subir llegando con ?e=<token>
    | (el enlace del QR). Vacío = cualquiera con el enlace puede subir.
    | moderation: "post" publica al instante; "pre" deja la foto pendiente de
    | aprobación.
    |
    */

    'upload_token' => env('CONVIVIO_UPLOAD_TOKEN'),

    // URL base que codifica el QR (la que abren los celulares). Vacío = APP_URL.
    'public_url' => env('CONVIVIO_PUBLIC_URL'),

    'uploads_open' => (bool) env('CONVIVIO_UPLOADS_OPEN', true),

    'moderation' => env('CONVIVIO_MODERATION', 'post'),

    'disk' => env('CONVIVIO_PHOTOS_DISK', 'photos'),

    'max_upload_bytes' => 15 * 1024 * 1024,

    'allowed_mimes' => ['image/jpeg', 'image/png', 'image/webp'],

    'upload_url_ttl_minutes' => 10,

    // Límite de fotos por IP en una ventana de 10 minutos.
    'uploads_per_window' => 40,

    // Fotos que nunca se completaron se limpian después de este tiempo.
    'stale_upload_hours' => 6,

];
