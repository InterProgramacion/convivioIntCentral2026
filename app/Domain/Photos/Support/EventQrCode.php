<?php

namespace App\Domain\Photos\Support;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * Código QR que lleva a los invitados al muro con permiso para subir fotos.
 */
class EventQrCode
{
    public function url(): string
    {
        $base = rtrim((string) (config('convivio.public_url') ?: config('app.url')), '/');
        $token = config('convivio.upload_token');

        return filled($token)
            ? $base.'/?'.http_build_query(['e' => $token])
            : $base.'/';
    }

    /**
     * URL legible para imprimir debajo del QR (sin protocolo).
     */
    public function displayUrl(): string
    {
        return (string) preg_replace('#^https?://#', '', $this->url());
    }

    public function svg(int $size = 480): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size, 2, null, null, Fill::uniformColor(new Rgb(255, 255, 255), new Rgb(19, 46, 34))),
            new SvgImageBackEnd,
        );

        // Corrección alta: el QR sigue funcionando impreso, arrugado o proyectado.
        $svg = (new Writer($renderer))->writeString($this->url(), 'UTF-8', ErrorCorrectionLevel::H());

        return trim((string) preg_replace('/^<\?xml.*?\?>/', '', $svg));
    }
}
