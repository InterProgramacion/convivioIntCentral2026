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

    /*
    |--------------------------------------------------------------------------
    | Límites de subida (para no pasar del plan gratuito de R2)
    |--------------------------------------------------------------------------
    |
    | max_photo_side: lado mayor (px) al que el navegador redimensiona la foto.
    | max_upload_bytes: tamaño máximo aceptado por archivo (original o miniatura).
    | uploads_per_window: fotos por IP cada 10 minutos.
    | uploads_per_ip: fotos por IP en todo el evento (0 = sin límite). Ojo: en el
    |   Wi-Fi del lugar todos comparten la misma IP pública.
    | storage_limit_gb: al llegar a este total se cierran las subidas (0 = sin límite).
    |
    */

    'max_photo_side' => (int) env('CONVIVIO_MAX_PHOTO_SIDE', 2048),

    'max_upload_bytes' => (int) round((float) env('CONVIVIO_MAX_UPLOAD_MB', 5) * 1024 * 1024),

    'uploads_per_window' => (int) env('CONVIVIO_UPLOADS_PER_WINDOW', 40),

    'uploads_per_ip' => (int) env('CONVIVIO_UPLOADS_PER_IP', 0),

    'storage_limit_gb' => (float) env('CONVIVIO_STORAGE_LIMIT_GB', 9),

    // Peso estimado de una miniatura mientras su tamaño real no se conoce.
    'thumb_estimate_bytes' => 150 * 1024,

    'allowed_mimes' => ['image/jpeg', 'image/png', 'image/webp'],

    'upload_url_ttl_minutes' => 10,

    // Fotos que nunca se completaron se limpian después de este tiempo.
    'stale_upload_hours' => 6,

];
