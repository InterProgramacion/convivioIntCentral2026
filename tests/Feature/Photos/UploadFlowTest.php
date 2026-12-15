<?php

use App\Domain\Photos\Enums\PhotoStatus;
use App\Domain\Photos\Enums\PhotoTag;
use App\Domain\Photos\Enums\ReactionType;
use App\Domain\Photos\Models\Photo;
use App\Livewire\Gallery\Home;
use App\Livewire\Gallery\Uploader;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('photos', ['serve' => true, 'visibility' => 'public']);
    config(['convivio.disk' => 'photos', 'convivio.upload_token' => null, 'convivio.moderation' => 'post']);
});

function startUpload(array $meta = [], ?string $token = null): array
{
    return Livewire::test(Uploader::class, ['token' => $token])
        ->call('startUpload', [...['mime' => 'image/jpeg', 'size' => 500_000, 'width' => 2048, 'height' => 1536, 'uploader_name' => 'Sofía - Mesa 4'], ...$meta])
        ->effects['returns'][0];
}

it('shows the gallery home page', function () {
    Photo::factory()->count(2)->create();

    $this->get(route('home'))
        ->assertOk()
        ->assertSee(config('convivio.event_name'))
        ->assertSeeText('2 fotos en vivo');
});

it('only lists published photos in the gallery', function () {
    Photo::factory()->create(['caption' => 'visible-photo']);
    Photo::factory()->hidden()->create(['caption' => 'hidden-photo']);
    Photo::factory()->pending()->create(['caption' => 'pending-photo']);

    Livewire::test(Home::class)
        ->assertSee('visible-photo')
        ->assertDontSee('hidden-photo')
        ->assertDontSee('pending-photo');
});

it('issues signed upload urls and registers an uploading photo', function () {
    $result = startUpload(['caption' => '¡Salud!', 'tag' => 'brindis']);

    expect($result['ok'])->toBeTrue()
        ->and($result['url'])->toContain('originals/')
        ->and($result['thumb_url'])->toContain('thumbs/');

    $photo = Photo::findOrFail($result['photo_id']);
    expect($photo->status)->toBe(PhotoStatus::Uploading)
        ->and($photo->caption)->toBe('¡Salud!')
        ->and($photo->tag)->toBe(PhotoTag::Toast)
        ->and($photo->uploader_name)->toBe('Sofía - Mesa 4')
        ->and($photo->ip_hash)->not->toBeNull();
});

it('publishes the photo once both files are stored', function () {
    $result = startUpload();
    $photo = Photo::findOrFail($result['photo_id']);

    Storage::disk('photos')->put($photo->path, str_repeat('x', 1000));
    Storage::disk('photos')->put($photo->thumb_path, 'thumb');

    Livewire::test(Uploader::class)
        ->call('completeUpload', $photo->id)
        ->assertDispatched('photo-uploaded')
        ->assertReturned(['ok' => true, 'status' => 'published']);

    expect($photo->fresh()->status)->toBe(PhotoStatus::Published)
        ->and($photo->fresh()->published_at)->not->toBeNull()
        ->and($photo->fresh()->size)->toBe(1000);
});

it('leaves the photo pending when moderation is required first', function () {
    config(['convivio.moderation' => 'pre']);
    $photo = Photo::findOrFail(startUpload()['photo_id']);
    Storage::disk('photos')->put($photo->path, 'x');
    Storage::disk('photos')->put($photo->thumb_path, 'x');

    Livewire::test(Uploader::class)->call('completeUpload', $photo->id);

    expect($photo->fresh()->status)->toBe(PhotoStatus::Pending);
});

it('rejects completing an upload whose files never arrived', function () {
    $photo = Photo::findOrFail(startUpload()['photo_id']);

    Livewire::test(Uploader::class)
        ->call('completeUpload', $photo->id)
        ->assertNotDispatched('photo-uploaded');

    expect($photo->fresh()->status)->toBe(PhotoStatus::Uploading);
});

it('discards uploads larger than the limit', function () {
    config(['convivio.max_upload_bytes' => 100]);
    $photo = Photo::factory()->uploading()->create();
    Storage::disk('photos')->put($photo->path, str_repeat('x', 500));
    Storage::disk('photos')->put($photo->thumb_path, 'x');

    Livewire::test(Uploader::class)->call('completeUpload', $photo->id);

    expect(Photo::withTrashed()->find($photo->id))->toBeNull();
    Storage::disk('photos')->assertMissing($photo->path);
});

it('requires the QR token when one is configured', function () {
    config(['convivio.upload_token' => 'secreto-qr']);

    expect(startUpload())->toMatchArray(['ok' => false])
        ->and(startUpload(token: 'otro'))->toMatchArray(['ok' => false])
        ->and(startUpload(token: 'secreto-qr'))->toMatchArray(['ok' => true]);
});

it('remembers a valid QR token in the session and shows the uploader', function () {
    config(['convivio.upload_token' => 'secreto-qr']);

    $this->get(route('home'))->assertSeeText('escanea el código QR');

    $this->get(route('home', ['e' => 'secreto-qr']))->assertSessionHas(Home::TOKEN_SESSION_KEY, 'secreto-qr');
    $this->get(route('home'))->assertSeeText('Subir mi foto');
});

it('rejects uploads when uploads are closed', function () {
    config(['convivio.uploads_open' => false]);

    expect(startUpload())->toMatchArray(['ok' => false]);
    expect(Photo::count())->toBe(0);
});

it('rejects unsupported file types', function () {
    expect(startUpload(['mime' => 'application/pdf']))->toMatchArray(['ok' => false]);
    expect(Photo::count())->toBe(0);
});

it('requires a name or table to sign the photo', function () {
    expect(startUpload(['uploader_name' => '  ']))->toMatchArray(['ok' => false]);
    expect(Photo::count())->toBe(0);
});

it('rejects unknown tags', function () {
    expect(startUpload(['tag' => 'otra']))->toMatchArray(['ok' => false]);
});

it('counts one reaction per visitor and type, and toggles it off', function () {
    $photo = Photo::factory()->create();

    $first = Livewire::test(Home::class)->call('react', $photo->id, ReactionType::Heart->value);
    expect($first->effects['returns'][0]['reactions']['heart'])->toBe(1)
        ->and($photo->fresh()->reactions_heart)->toBe(1);

    Livewire::test(Home::class)->call('react', $photo->id, ReactionType::Heart->value);
    expect($photo->fresh()->reactions_heart)->toBe(0);
});

it('ignores reactions to photos that are not published', function () {
    $photo = Photo::factory()->hidden()->create();

    Livewire::test(Home::class)->call('react', $photo->id, ReactionType::Tree->value)->assertReturned(null);

    expect($photo->fresh()->reactions_tree)->toBe(0);
});

it('rate limits uploads per visitor', function () {
    config(['convivio.uploads_per_window' => 2]);

    expect(startUpload()['ok'])->toBeTrue()
        ->and(startUpload()['ok'])->toBeTrue()
        ->and(startUpload()['ok'])->toBeFalse();
});

it('caps the total photos per visitor when configured', function () {
    config(['convivio.uploads_per_ip' => 2]);

    expect(startUpload()['ok'])->toBeTrue()
        ->and(startUpload()['ok'])->toBeTrue()
        ->and(startUpload())->toMatchArray(['ok' => false, 'message' => __('Ya alcanzaste el máximo de fotos permitidas. ¡Gracias por compartir!')]);
});

it('does not cap photos per visitor when the limit is zero', function () {
    config(['convivio.uploads_per_ip' => 0]);

    foreach (range(1, 3) as $i) {
        expect(startUpload()['ok'])->toBeTrue();
    }
});

it('closes uploads once the storage limit is reached', function () {
    // 1 MB de límite; la foto existente ocupa 900 KB + miniatura.
    config(['convivio.storage_limit_gb' => 1 / 1024, 'convivio.thumb_estimate_bytes' => 50_000]);
    Photo::factory()->create(['size' => 900_000, 'thumb_size' => 60_000]);

    expect(startUpload(['size' => 500_000]))->toMatchArray(['ok' => false, 'message' => __('El álbum del evento ya está lleno. ¡Gracias por compartir tus fotos!')]);
});

it('ignores deleted photos when measuring storage', function () {
    config(['convivio.storage_limit_gb' => 1 / 1024, 'convivio.thumb_estimate_bytes' => 50_000]);
    Photo::factory()->create(['size' => 900_000, 'thumb_size' => 60_000])->delete();

    expect(startUpload(['size' => 500_000])['ok'])->toBeTrue();
});

it('records the thumbnail size and rejects oversized thumbnails', function () {
    $photo = Photo::findOrFail(startUpload()['photo_id']);
    Storage::disk('photos')->put($photo->path, 'x');
    Storage::disk('photos')->put($photo->thumb_path, str_repeat('t', 300));

    Livewire::test(Uploader::class)->call('completeUpload', $photo->id);
    expect($photo->fresh()->thumb_size)->toBe(300);

    config(['convivio.max_upload_bytes' => 100]);
    $big = Photo::factory()->uploading()->create();
    Storage::disk('photos')->put($big->path, 'x');
    Storage::disk('photos')->put($big->thumb_path, str_repeat('t', 500));

    Livewire::test(Uploader::class)->call('completeUpload', $big->id);
    expect(Photo::withTrashed()->find($big->id))->toBeNull();
});

it('resizes photos in the browser to the configured side', function () {
    config(['convivio.max_photo_side' => 1600]);

    Livewire::test(Uploader::class)->assertSeeHtml('maxSide: 1600');
});

it('prunes uploads that were never completed', function () {
    $stale = Photo::factory()->uploading()->create(['created_at' => now()->subDay()]);
    $recent = Photo::factory()->uploading()->create();

    $this->artisan('photos:prune-stale')->assertSuccessful();

    expect(Photo::withTrashed()->find($stale->id))->toBeNull()
        ->and(Photo::find($recent->id))->not->toBeNull();
});
