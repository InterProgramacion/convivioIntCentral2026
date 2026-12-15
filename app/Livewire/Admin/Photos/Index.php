<?php

namespace App\Livewire\Admin\Photos;

use App\Domain\Photos\Actions\DeletePhoto;
use App\Domain\Photos\Actions\ModeratePhoto;
use App\Domain\Photos\Enums\PhotoStatus;
use App\Domain\Photos\Exceptions\InvalidPhotoTransition;
use App\Domain\Photos\Models\Photo;
use App\Domain\Shared\Permissions\PermissionCatalog;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Moderación de fotos (ObjectList): filtrar por estado, publicar, ocultar o eliminar.
 */
#[Title('Fotos')]
class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $status = '';

    #[Url]
    public string $search = '';

    public function mount(): void
    {
        $this->authorize(PermissionCatalog::PHOTOS_VIEW);
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    /**
     * @return LengthAwarePaginator<int, Photo>
     */
    #[Computed]
    public function photos(): LengthAwarePaginator
    {
        return Photo::query()
            ->with('moderator')
            ->where('status', '!=', PhotoStatus::Uploading)
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('uploader_name', 'like', "%{$this->search}%")
                ->orWhere('caption', 'like', "%{$this->search}%")))
            ->latest()
            ->paginate(24);
    }

    /**
     * @return array<string, int>
     */
    #[Computed]
    public function counts(): array
    {
        /** @var array<string, int> $counts */
        $counts = Photo::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total): int => (int) $total)
            ->all();

        return $counts;
    }

    public function publish(string $photoId, ModeratePhoto $action): void
    {
        $this->moderate($photoId, PhotoStatus::Published, $action);
    }

    public function hide(string $photoId, ModeratePhoto $action): void
    {
        $this->moderate($photoId, PhotoStatus::Hidden, $action);
    }

    public function delete(string $photoId, DeletePhoto $action): void
    {
        $this->authorize(PermissionCatalog::PHOTOS_DELETE);

        $action->handle(Photo::findOrFail($photoId), $this->user());
        unset($this->photos, $this->counts);

        Flux::toast(__('Foto eliminada.'), variant: 'success');
    }

    private function moderate(string $photoId, PhotoStatus $to, ModeratePhoto $action): void
    {
        $this->authorize(PermissionCatalog::PHOTOS_MODERATE);

        try {
            $action->handle(Photo::findOrFail($photoId), $to, $this->user());
        } catch (InvalidPhotoTransition $e) {
            Flux::toast($e->getMessage(), variant: 'danger');

            return;
        }

        unset($this->photos, $this->counts);

        Flux::toast($to === PhotoStatus::Published ? __('Foto publicada.') : __('Foto oculta.'), variant: 'success');
    }

    private function user(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }

    public function render(): mixed
    {
        return view('livewire.admin.photos.index', [
            'statuses' => [PhotoStatus::Pending, PhotoStatus::Published, PhotoStatus::Hidden],
        ]);
    }
}
