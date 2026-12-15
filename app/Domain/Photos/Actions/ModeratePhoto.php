<?php

namespace App\Domain\Photos\Actions;

use App\Domain\Photos\Enums\PhotoStatus;
use App\Domain\Photos\Exceptions\InvalidPhotoTransition;
use App\Domain\Photos\Models\Photo;
use App\Models\User;

/**
 * Publica, aprueba u oculta una foto.
 */
class ModeratePhoto
{
    public function handle(Photo $photo, PhotoStatus $to, User $moderator): Photo
    {
        if (! $photo->status->canTransitionTo($to)) {
            throw InvalidPhotoTransition::for($photo->status, $to);
        }

        $photo->update([
            'status' => $to,
            'moderated_by' => $moderator->id,
            'moderated_at' => now(),
            'published_at' => $to === PhotoStatus::Published ? ($photo->published_at ?? now()) : $photo->published_at,
        ]);

        return $photo;
    }
}
