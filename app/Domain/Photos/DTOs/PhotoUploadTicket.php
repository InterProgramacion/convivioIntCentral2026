<?php

namespace App\Domain\Photos\DTOs;

/**
 * URLs firmadas para que el navegador suba la foto directo al almacenamiento.
 */
final readonly class PhotoUploadTicket
{
    /**
     * @param  array<string, mixed>  $headers
     * @param  array<string, mixed>  $thumbHeaders
     */
    public function __construct(
        public string $photoId,
        public string $url,
        public array $headers,
        public string $thumbUrl,
        public array $thumbHeaders,
    ) {}

    /**
     * @return array{photo_id: string, url: string, headers: array<string, mixed>, thumb_url: string, thumb_headers: array<string, mixed>}
     */
    public function toArray(): array
    {
        return [
            'photo_id' => $this->photoId,
            'url' => $this->url,
            'headers' => $this->headers,
            'thumb_url' => $this->thumbUrl,
            'thumb_headers' => $this->thumbHeaders,
        ];
    }
}
