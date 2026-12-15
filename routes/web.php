<?php

use App\Domain\Shared\Permissions\PermissionCatalog;
use App\Http\Controllers\Admin\DownloadEventQrController;
use App\Livewire\Admin\Photos\Index as AdminPhotos;
use App\Livewire\Admin\Qr\Show as AdminQr;
use App\Livewire\Admin\Tags\Index as AdminTags;
use App\Livewire\Gallery\Home;
use App\Livewire\Gallery\Screen;
use Illuminate\Support\Facades\Route;

Route::livewire('/', Home::class)->name('home');
Route::livewire('pantalla', Screen::class)->name('screen');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::redirect('dashboard', 'admin/fotos')->name('dashboard');

    Route::livewire('admin/fotos', AdminPhotos::class)
        ->middleware('permission:'.PermissionCatalog::PHOTOS_VIEW)
        ->name('admin.photos');

    Route::middleware('permission:'.PermissionCatalog::PHOTOS_VIEW)->group(function () {
        Route::livewire('admin/qr', AdminQr::class)->name('admin.qr');
        Route::get('admin/qr/descargar', DownloadEventQrController::class)->name('admin.qr.download');
    });

    Route::livewire('admin/etiquetas', AdminTags::class)
        ->middleware('permission:'.PermissionCatalog::TAGS_MANAGE)
        ->name('admin.tags');
});

require __DIR__.'/settings.php';
