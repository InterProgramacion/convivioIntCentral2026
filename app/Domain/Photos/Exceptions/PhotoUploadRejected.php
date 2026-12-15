<?php

namespace App\Domain\Photos\Exceptions;

use RuntimeException;

class PhotoUploadRejected extends RuntimeException
{
    public static function closed(): self
    {
        return new self(__('La subida de fotos no está disponible en este momento.'));
    }

    public static function rateLimited(int $seconds): self
    {
        return new self(__('Subiste muchas fotos seguidas. Intenta de nuevo en :seconds segundos.', ['seconds' => $seconds]));
    }

    public static function ipQuotaReached(): self
    {
        return new self(__('Ya alcanzaste el máximo de fotos permitidas. ¡Gracias por compartir!'));
    }

    public static function storageFull(): self
    {
        return new self(__('El álbum del evento ya está lleno. ¡Gracias por compartir tus fotos!'));
    }

    public static function missingFiles(): self
    {
        return new self(__('No recibimos la foto completa. Intenta subirla de nuevo.'));
    }

    public static function tooLarge(): self
    {
        return new self(__('La foto es demasiado grande.'));
    }
}
