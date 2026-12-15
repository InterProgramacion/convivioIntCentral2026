<?php

namespace App\Livewire\Gallery;

use App\Domain\Photos\Actions\CompletePhotoUpload;
use App\Domain\Photos\Actions\StartPhotoUpload;
use App\Domain\Photos\DTOs\PhotoUploadData;
use App\Domain\Photos\Enums\PhotoStatus;
use App\Domain\Photos\Exceptions\InvalidPhotoTransition;
use App\Domain\Photos\Exceptions\PhotoUploadRejected;
use App\Domain\Photos\Models\Photo;
use App\Domain\Photos\Models\PhotoTag;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Subida de fotos sin login. El navegador redimensiona la foto, pide URLs firmadas
 * (startUpload), sube directo al almacenamiento y confirma (completeUpload).
 */
class Uploader extends Component
{
    #[Locked]
    public ?string $token = null;

    /**
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    public function startUpload(array $meta, StartPhotoUpload $action): array
    {
        $validated = Validator::make(
            [...$meta, 'uploader_name' => is_string($meta['uploader_name'] ?? null) ? trim($meta['uploader_name']) : null],
            [
                'mime' => ['required', 'string', Rule::in(config('convivio.allowed_mimes'))],
                'size' => ['required', 'integer', 'min:1'],
                'width' => ['nullable', 'integer', 'min:1', 'max:20000'],
                'height' => ['nullable', 'integer', 'min:1', 'max:20000'],
                'caption' => ['nullable', 'string', 'max:140'],
                'tag' => ['nullable', 'string', Rule::exists('photo_tags', 'slug')->where('is_active', true)],
                'uploader_name' => ['required', 'string', 'max:60'],
            ],
            [
                'uploader_name.required' => __('Escribe tu nombre o tu mesa para firmar la foto.'),
            ],
        );

        if ($validated->fails()) {
            return ['ok' => false, 'message' => $validated->errors()->first()];
        }

        $data = $validated->validated();

        try {
            $ticket = $action->handle(new PhotoUploadData(
                mime: $data['mime'],
                size: (int) $data['size'],
                width: isset($data['width']) ? (int) $data['width'] : null,
                height: isset($data['height']) ? (int) $data['height'] : null,
                uploaderName: filled($data['uploader_name'] ?? null) ? trim($data['uploader_name']) : null,
                caption: filled($data['caption'] ?? null) ? trim($data['caption']) : null,
                tag: $data['tag'] ?? null,
                token: $this->token,
                ipHash: hash('sha256', (string) request()->ip().'|'.config('app.key')),
            ));
        } catch (PhotoUploadRejected $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }

        return ['ok' => true, ...$ticket->toArray()];
    }

    /**
     * @return array<string, mixed>
     */
    public function completeUpload(string $photoId, CompletePhotoUpload $action): array
    {
        $photo = Photo::query()->where('status', PhotoStatus::Uploading)->find($photoId);

        if ($photo === null) {
            return ['ok' => false, 'message' => __('No encontramos esa subida. Intenta de nuevo.')];
        }

        try {
            $photo = $action->handle($photo);
        } catch (PhotoUploadRejected|InvalidPhotoTransition $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }

        $this->dispatch('photo-uploaded');

        return ['ok' => true, 'status' => $photo->status->value];
    }

    public function render(): mixed
    {
        return view('livewire.gallery.uploader', [
            'needsApproval' => config('convivio.moderation') === 'pre',
            'tags' => PhotoTag::query()->active()->ordered()->get(),
        ]);
    }
}
