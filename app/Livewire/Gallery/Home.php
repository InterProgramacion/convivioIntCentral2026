<?php

namespace App\Livewire\Gallery;

use App\Domain\Photos\Actions\ReactToPhoto;
use App\Domain\Photos\Enums\ReactionType;
use App\Domain\Photos\Models\Photo;
use App\Domain\Photos\Support\UploadGate;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Página principal: invitación en video, botón para subir y galería en vivo.
 */
#[Layout('layouts::public')]
class Home extends Component
{
    public const string TOKEN_SESSION_KEY = 'convivio_upload_token';

    public int $perPage = 24;

    public function mount(Request $request, UploadGate $gate): void
    {
        $token = $request->query('e');

        // El token del QR se recuerda en la sesión para que el invitado pueda volver sin el enlace.
        if (is_string($token) && $gate->accepts($token)) {
            session([self::TOKEN_SESSION_KEY => $token]);
        }
    }

    #[Computed]
    public function canUpload(): bool
    {
        return app(UploadGate::class)->accepts(session(self::TOKEN_SESSION_KEY));
    }

    #[Computed]
    public function uploadToken(): ?string
    {
        $token = session(self::TOKEN_SESSION_KEY);

        return is_string($token) ? $token : null;
    }

    /**
     * @return Collection<int, Photo>
     */
    #[Computed]
    public function photos(): Collection
    {
        return Photo::query()
            ->with('photoTag')
            ->published()
            ->latest('published_at')
            ->limit($this->perPage)
            ->get();
    }

    #[Computed]
    public function totalPhotos(): int
    {
        return Photo::query()->published()->count();
    }

    /**
     * @return list<string>
     */
    #[Computed]
    public function myReactions(): array
    {
        return ReactToPhoto::givenBy(session()->driver());
    }

    /**
     * @return array{reacted: bool, reactions: array<string, int>}|null
     */
    public function react(string $photoId, string $type, ReactToPhoto $action): ?array
    {
        $photo = Photo::query()->published()->find($photoId);
        $reaction = ReactionType::tryFrom($type);

        if ($photo === null || $reaction === null) {
            return null;
        }

        $result = $action->handle($photo, $reaction, session()->driver());
        unset($this->photos, $this->myReactions);

        return $result;
    }

    public function loadMore(): void
    {
        $this->perPage += 24;
    }

    #[On('photo-uploaded')]
    public function refreshGallery(): void
    {
        unset($this->photos, $this->totalPhotos);
    }

    public function render(): mixed
    {
        return view('livewire.gallery.home', [
            'reactionTypes' => ReactionType::cases(),
        ])
            ->title(config('convivio.event_name'));
    }
}
