<?php

namespace App\Domain\Photos\Support;

/**
 * Decide si un invitado (sin login) puede subir fotos.
 */
class UploadGate
{
    public function isOpen(): bool
    {
        return (bool) config('convivio.uploads_open');
    }

    public function requiresToken(): bool
    {
        return filled(config('convivio.upload_token'));
    }

    public function accepts(?string $token): bool
    {
        if (! $this->isOpen()) {
            return false;
        }

        if (! $this->requiresToken()) {
            return true;
        }

        return is_string($token) && hash_equals((string) config('convivio.upload_token'), $token);
    }
}
