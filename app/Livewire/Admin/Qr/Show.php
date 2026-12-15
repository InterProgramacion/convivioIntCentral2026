<?php

namespace App\Livewire\Admin\Qr;

use App\Domain\Photos\Support\EventQrCode;
use App\Domain\Photos\Support\UploadGate;
use App\Domain\Shared\Permissions\PermissionCatalog;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Póster imprimible con el QR del evento.
 */
#[Title('Código QR')]
class Show extends Component
{
    public function mount(): void
    {
        $this->authorize(PermissionCatalog::PHOTOS_VIEW);
    }

    public function render(EventQrCode $qr, UploadGate $gate): mixed
    {
        return view('livewire.admin.qr.show', [
            'svg' => $qr->svg(560),
            'url' => $qr->url(),
            'displayUrl' => $qr->displayUrl(),
            'requiresToken' => $gate->requiresToken(),
            'uploadsOpen' => $gate->isOpen(),
            'usesLocalhost' => str_contains($qr->url(), 'localhost') || str_contains($qr->url(), '127.0.0.1'),
        ]);
    }
}
