<?php

namespace App\Domain\Photos\Actions;

use App\Domain\Photos\Enums\PhotoStatus;
use App\Domain\Photos\Exceptions\InvalidPhotoTransition;
use App\Domain\Photos\Exceptions\PhotoUploadRejected;
use App\Domain\Photos\Models\Photo;
use Illuminate\Support\Facades\Storage;

/**
 * Confirma que los archivos llegaron al almacenamiento y publica la foto
 * (o la deja pendiente si la moderación es previa).
 */
class CompletePhotoUpload
{
    public function handle(Photo $photo): Photo
    {
        $target = config('convivio.moderation') === 'pre'
            ? PhotoStatus::Pending
            : PhotoStatus::Published;

        if (! $photo->status->canTransitionTo($target)) {
            throw InvalidPhotoTransition::for($photo->status, $target);
        }

        $storage = Storage::disk($photo->disk);

        if (! $storage->exists($photo->path) || ! $storage->exists($photo->thumb_path)) {
            throw PhotoUploadRejected::missingFiles();
        }

        // Las URLs firmadas no limitan el peso: se verifica el tamaño real de ambos archivos.
        $size = $storage->size($photo->path);
        $thumbSize = $storage->size($photo->thumb_path);
        $max = (int) config('convivio.max_upload_bytes');

        if ($size > $max || $thumbSize > $max) {
            $storage->delete([$photo->path, $photo->thumb_path]);
            $photo->forceDelete();

            throw PhotoUploadRejected::tooLarge();
        }

        $photo->update([
            'size' => $size,
            'thumb_size' => $thumbSize,
            'status' => $target,
            'published_at' => $target === PhotoStatus::Published ? now() : null,
        ]);

        return $photo;
    }
}
