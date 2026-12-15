<?php

namespace App\Livewire\Admin\Tags;

use App\Domain\Photos\Models\PhotoTag;
use App\Domain\Shared\Permissions\PermissionCatalog;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Etiquetas que los invitados eligen al subir una foto: crear, editar, ordenar y desactivar.
 *
 * El slug se genera al crearla y no cambia, porque las fotos lo guardan en photos.tag.
 */
#[Title('Etiquetas')]
class Index extends Component
{
    public ?int $editingId = null;

    public string $name = '';

    public string $emoji = '';

    public function mount(): void
    {
        $this->authorize(PermissionCatalog::TAGS_MANAGE);
    }

    /**
     * @return Collection<int, PhotoTag>
     */
    #[Computed]
    public function tags(): Collection
    {
        return PhotoTag::query()->ordered()->withCount('photos')->get();
    }

    public function save(): void
    {
        $this->authorize(PermissionCatalog::TAGS_MANAGE);

        $this->name = ltrim(trim($this->name), '#');
        $this->emoji = trim($this->emoji);

        $this->validate([
            'name' => ['required', 'string', 'max:30'],
            'emoji' => ['nullable', 'string', 'max:16'],
        ], [], ['name' => __('nombre'), 'emoji' => __('emoji')]);

        $attributes = ['name' => $this->name, 'emoji' => $this->emoji !== '' ? $this->emoji : null];

        if ($this->editingId !== null) {
            PhotoTag::query()->findOrFail($this->editingId)->update($attributes);
            Flux::toast(__('Etiqueta actualizada.'), variant: 'success');
        } else {
            PhotoTag::query()->create([
                ...$attributes,
                'slug' => $this->uniqueSlug($this->name),
                'sort_order' => (int) PhotoTag::query()->max('sort_order') + 1,
            ]);
            Flux::toast(__('Etiqueta creada.'), variant: 'success');
        }

        $this->cancel();
    }

    public function edit(int $id): void
    {
        $tag = PhotoTag::query()->findOrFail($id);

        $this->editingId = $tag->id;
        $this->name = $tag->name;
        $this->emoji = (string) $tag->emoji;
        $this->resetValidation();
    }

    public function cancel(): void
    {
        $this->reset('editingId', 'name', 'emoji');
        $this->resetValidation();
    }

    public function toggle(int $id): void
    {
        $this->authorize(PermissionCatalog::TAGS_MANAGE);

        $tag = PhotoTag::query()->findOrFail($id);
        $tag->update(['is_active' => ! $tag->is_active]);
    }

    public function move(int $id, string $direction): void
    {
        $this->authorize(PermissionCatalog::TAGS_MANAGE);

        /** @var list<int> $ids */
        $ids = PhotoTag::query()->ordered()->pluck('id')->map(fn (mixed $value): int => (int) $value)->values()->all();
        $index = array_search($id, $ids, true);

        if ($index === false) {
            return;
        }

        $target = $direction === 'up' ? $index - 1 : $index + 1;

        if (! isset($ids[$target])) {
            return;
        }

        [$ids[$index], $ids[$target]] = [$ids[$target], $ids[$index]];

        foreach ($ids as $position => $tagId) {
            PhotoTag::query()->whereKey($tagId)->update(['sort_order' => $position + 1]);
        }
    }

    public function delete(int $id): void
    {
        $this->authorize(PermissionCatalog::TAGS_MANAGE);

        $tag = PhotoTag::query()->withCount('photos')->findOrFail($id);

        if ($tag->photos_count > 0) {
            Flux::toast(__('Hay fotos con esta etiqueta. Desactívala para que ya no aparezca al subir.'), variant: 'danger');

            return;
        }

        $tag->delete();

        if ($this->editingId === $id) {
            $this->cancel();
        }

        Flux::toast(__('Etiqueta eliminada.'), variant: 'success');
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name, '_'), 16, '') ?: 'etiqueta';
        $slug = $base;
        $suffix = 2;

        while (PhotoTag::query()->where('slug', $slug)->exists()) {
            $slug = $base.'_'.$suffix++;
        }

        return $slug;
    }

    public function render(): mixed
    {
        return view('livewire.admin.tags.index');
    }
}
