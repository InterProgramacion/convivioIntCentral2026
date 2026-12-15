<?php

namespace App\Domain\Photos\Enums;

enum PhotoStatus: string
{
    /** Registro creado; el navegador todavía está subiendo los archivos. */
    case Uploading = 'uploading';

    /** Subida completa, esperando aprobación (moderación "pre"). */
    case Pending = 'pending';

    /** Visible en la galería. */
    case Published = 'published';

    /** Oculta por un moderador. */
    case Hidden = 'hidden';

    /**
     * @return list<self>
     */
    public static function allowedTransitionsFrom(self $from): array
    {
        return match ($from) {
            self::Uploading => [self::Pending, self::Published],
            self::Pending => [self::Published, self::Hidden],
            self::Published => [self::Hidden],
            self::Hidden => [self::Published],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, self::allowedTransitionsFrom($this), true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Uploading => __('Subiendo'),
            self::Pending => __('Pendiente'),
            self::Published => __('Publicada'),
            self::Hidden => __('Oculta'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Uploading => 'zinc',
            self::Pending => 'amber',
            self::Published => 'green',
            self::Hidden => 'red',
        };
    }
}
