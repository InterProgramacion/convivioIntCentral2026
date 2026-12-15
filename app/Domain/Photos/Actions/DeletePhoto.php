<?php

namespace App\Domain\Photos\Actions;

use App\Domain\Photos\Models\Photo;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * Elimina los archivos de una foto. El registro queda con soft delete para
 * conservar quién la quitó y cuándo.
 */
class DeletePhoto
{
    public function handle(Photo $photo, User $moderator): void
    {
        Storage::disk($photo->disk)->delete([$photo->path, $photo->thumb_path]);

        $photo->update([
            'moderated_by' => $moderator->id,
            'moderated_at' => now(),
        ]);

        $photo->delete();
    }
}
