<?php

namespace App\Domain\Photos\Actions;

use App\Domain\Photos\Enums\PhotoStatus;
use App\Domain\Photos\Models\Photo;
use Illuminate\Support\Facades\Storage;

/**
 * Limpia fotos cuya subida nunca se completó (el invitado cerró la página, perdió señal, etc.).
 */
class PruneStaleUploads
{
    public function handle(): int
    {
        $count = 0;

        Photo::query()
            ->where('status', PhotoStatus::Uploading)
            ->where('created_at', '<', now()->subHours((int) config('convivio.stale_upload_hours')))
            ->each(function (Photo $photo) use (&$count): void {
                Storage::disk($photo->disk)->delete([$photo->path, $photo->thumb_path]);
                $photo->forceDelete();
                $count++;
            });

        return $count;
    }
}
