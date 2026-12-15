<?php

use App\Domain\Shared\Permissions\PermissionCatalog;
use App\Livewire\Admin\Photos\Index as AdminPhotos;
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
});

require __DIR__.'/settings.php';
