<?php

namespace App\Domain\Photos\Actions;

use App\Domain\Photos\DTOs\PhotoUploadData;
use App\Domain\Photos\DTOs\PhotoUploadTicket;
use App\Domain\Photos\Enums\PhotoStatus;
use App\Domain\Photos\Exceptions\PhotoUploadRejected;
use App\Domain\Photos\Models\Photo;
use App\Domain\Photos\Support\StorageQuota;
use App\Domain\Photos\Support\UploadGate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Registra una foto nueva y entrega URLs firmadas para subirla (original + miniatura)
 * directo al disco configurado (R2 en producción), sin pasar los bytes por el servidor.
 */
class StartPhotoUpload
{
    public function __construct(private UploadGate $gate, private StorageQuota $quota) {}

    public function handle(PhotoUploadData $data): PhotoUploadTicket
    {
        if (! $this->gate->accepts($data->token)) {
            throw PhotoUploadRejected::closed();
        }

        if ($data->size > (int) config('convivio.max_upload_bytes')) {
            throw PhotoUploadRejected::tooLarge();
        }

        $perIp = (int) config('convivio.uploads_per_ip');

        if ($perIp > 0 && Photo::query()->where('ip_hash', $data->ipHash)->count() >= $perIp) {
            throw PhotoUploadRejected::ipQuotaReached();
        }

        if (! $this->quota->canStore($data->size)) {
            throw PhotoUploadRejected::storageFull();
        }

        $rateKey = 'photo-upload:'.$data->ipHash;

        if (RateLimiter::tooManyAttempts($rateKey, (int) config('convivio.uploads_per_window'))) {
            throw PhotoUploadRejected::rateLimited(RateLimiter::availableIn($rateKey));
        }

        RateLimiter::hit($rateKey, 600);

        $disk = (string) config('convivio.disk');
        $key = Str::lower((string) Str::ulid());
        $extension = $this->extensionFor($data->mime);

        $photo = Photo::create([
            'disk' => $disk,
            'path' => "originals/{$key}.{$extension}",
            'thumb_path' => "thumbs/{$key}.jpg",
            'mime' => $data->mime,
            'size' => $data->size,
            'width' => $data->width,
            'height' => $data->height,
            'uploader_name' => $data->uploaderName,
            'caption' => $data->caption,
            'tag' => $data->tag,
            'status' => PhotoStatus::Uploading,
            'ip_hash' => $data->ipHash,
        ]);

        $expiresAt = now()->addMinutes((int) config('convivio.upload_url_ttl_minutes'));
        $storage = Storage::disk($disk);

        $original = $storage->temporaryUploadUrl($photo->path, $expiresAt, ['ContentType' => $data->mime]);
        $thumb = $storage->temporaryUploadUrl($photo->thumb_path, $expiresAt, ['ContentType' => 'image/jpeg']);

        return new PhotoUploadTicket(
            photoId: $photo->id,
            url: $original['url'],
            headers: $original['headers'],
            thumbUrl: $thumb['url'],
            thumbHeaders: $thumb['headers'],
        );
    }

    private function extensionFor(string $mime): string
    {
        return match ($mime) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };
    }
}
