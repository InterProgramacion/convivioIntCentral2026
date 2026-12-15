<?php

namespace App\Domain\Photos\Support;

use App\Domain\Photos\Models\Photo;

/**
 * Suma el almacenamiento ocupado por las fotos para no pasar del plan gratuito de R2.
 *
 * Cuenta todas las fotos con archivos en el bucket (las eliminadas con soft delete ya
 * no tienen archivos). Las subidas en curso cuentan con el tamaño declarado, así
 * reservan su espacio antes de llegar.
 */
class StorageQuota
{
    public function limitBytes(): int
    {
        return (int) round((float) config('convivio.storage_limit_gb') * 1024 * 1024 * 1024);
    }

    public function isLimited(): bool
    {
        return $this->limitBytes() > 0;
    }

    public function usedBytes(): int
    {
        $thumbEstimate = (int) config('convivio.thumb_estimate_bytes');

        return (int) Photo::query()
            ->selectRaw('COALESCE(SUM(COALESCE(size, 0) + COALESCE(thumb_size, ?)), 0) AS used', [$thumbEstimate])
            ->value('used');
    }

    public function canStore(int $bytes): bool
    {
        if (! $this->isLimited()) {
            return true;
        }

        return $this->usedBytes() + $bytes + (int) config('convivio.thumb_estimate_bytes') <= $this->limitBytes();
    }
}
