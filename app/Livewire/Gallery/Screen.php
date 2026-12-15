<?php

namespace App\Livewire\Gallery;

use App\Domain\Photos\Models\Photo;
use App\Domain\Photos\Support\EventQrCode;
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
     * @return array<int, array{id: string, url: string, thumb: string, author: string|null, message: string|null, tag: string|null, time: string|null, reactions: array<string, int>}>
     */
    public function fetchSlides(): array
    {
        return Photo::query()
            ->with('photoTag')
            ->published()
            ->latest('published_at')
            ->limit(200)
            ->get()
            ->map(fn (Photo $photo): array => $photo->toWallArray())
            ->values()
            ->all();
    }

    public function render(): mixed
    {
        $qr = app(EventQrCode::class);

        return view('livewire.gallery.screen', [
            'slides' => $this->fetchSlides(),
            'qrSvg' => $qr->svg(320),
        ])
            ->title(__('Pantalla').' · '.config('convivio.event_name'));
    }
}
