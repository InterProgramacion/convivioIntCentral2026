<?php

namespace App\Livewire\Gallery;

use App\Domain\Photos\Models\Photo;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Presentación a pantalla completa para el proyector: rota las fotos publicadas
 * y agrega las nuevas en cuanto llegan.
 */
#[Layout('layouts::screen')]
class Screen extends Component
{
    /**
     * Lo llama el navegador cada cierto tiempo para agregar fotos nuevas.
     *
     * @return array<int, array{id: string, url: string, name: string|null, caption: string|null}>
     */
    public function fetchSlides(): array
    {
        return Photo::query()
            ->published()
            ->latest('published_at')
            ->limit(200)
            ->get()
            ->map(fn (Photo $photo): array => [
                'id' => $photo->id,
                'url' => $photo->url(),
                'name' => $photo->uploader_name,
                'caption' => $photo->caption,
            ])
            ->values()
            ->all();
    }

    public function render(): mixed
    {
        return view('livewire.gallery.screen', ['slides' => $this->fetchSlides()])
            ->title(__('Pantalla').' · '.config('convivio.event_name'));
    }
}
