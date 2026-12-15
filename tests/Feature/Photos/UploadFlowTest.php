<?php

use App\Domain\Photos\Enums\PhotoStatus;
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
        ->call('startUpload', [...['mime' => 'image/jpeg', 'size' => 500_000, 'width' => 2048, 'height' => 1536], ...$meta])
        ->effects['returns'][0];
}

it('shows the gallery home page', function () {
    Photo::factory()->count(2)->create();

    $this->get(route('home'))
        ->assertOk()
        ->assertSee(config('convivio.event_name'))
        ->assertSeeText('2 fotos');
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
    $result = startUpload(['caption' => 'Brindis']);

    expect($result['ok'])->toBeTrue()
        ->and($result['url'])->toContain('originals/')
        ->and($result['thumb_url'])->toContain('thumbs/');

    $photo = Photo::findOrFail($result['photo_id']);
    expect($photo->status)->toBe(PhotoStatus::Uploading)
        ->and($photo->caption)->toBe('Brindis')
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
    $this->get(route('home'))->assertSeeText('Subir fotos');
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

it('rate limits uploads per visitor', function () {
    config(['convivio.uploads_per_window' => 2]);

    expect(startUpload()['ok'])->toBeTrue()
        ->and(startUpload()['ok'])->toBeTrue()
        ->and(startUpload()['ok'])->toBeFalse();
});

it('prunes uploads that were never completed', function () {
    $stale = Photo::factory()->uploading()->create(['created_at' => now()->subDay()]);
    $recent = Photo::factory()->uploading()->create();

    $this->artisan('photos:prune-stale')->assertSuccessful();

    expect(Photo::withTrashed()->find($stale->id))->toBeNull()
        ->and(Photo::find($recent->id))->not->toBeNull();
});
