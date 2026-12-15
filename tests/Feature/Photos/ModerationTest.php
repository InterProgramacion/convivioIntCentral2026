<?php

use App\Domain\Photos\Enums\PhotoStatus;
use App\Domain\Photos\Models\Photo;
use App\Domain\Shared\Permissions\PermissionCatalog;
use App\Livewire\Admin\Photos\Index;
use App\Livewire\Gallery\Screen;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    Storage::fake('photos', ['serve' => true, 'visibility' => 'public']);
});

function userWithRole(string $role): User
{
    return tap(User::factory()->create(), fn (User $u) => $u->assignRole($role));
}

it('redirects guests to login', function () {
    $this->get(route('admin.photos'))->assertRedirect(route('login'));
});

it('forbids users without the photos.view permission', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.photos'))
        ->assertForbidden();
});

it('lets admins see the moderation list', function () {
    Photo::factory()->create(['uploader_name' => 'Ana']);
    Photo::factory()->uploading()->create(['uploader_name' => 'Incompleta']);

    $this->actingAs(userWithRole(PermissionCatalog::ROLE_ADMIN))
        ->get(route('admin.photos'))
        ->assertOk()
        ->assertSee('Ana')
        ->assertDontSee('Incompleta');
});

it('hides and republishes a photo', function () {
    $admin = userWithRole(PermissionCatalog::ROLE_MODERATOR);
    $photo = Photo::factory()->create();

    Livewire::actingAs($admin)->test(Index::class)->call('hide', $photo->id);
    expect($photo->fresh()->status)->toBe(PhotoStatus::Hidden)
        ->and($photo->fresh()->moderated_by)->toBe($admin->id);

    Livewire::actingAs($admin)->test(Index::class)->call('publish', $photo->id);
    expect($photo->fresh()->status)->toBe(PhotoStatus::Published);
});

it('approves a pending photo', function () {
    $photo = Photo::factory()->pending()->create();

    Livewire::actingAs(userWithRole(PermissionCatalog::ROLE_MODERATOR))
        ->test(Index::class)
        ->call('publish', $photo->id);

    expect($photo->fresh()->status)->toBe(PhotoStatus::Published)
        ->and($photo->fresh()->published_at)->not->toBeNull();
});

it('only lets users with photos.delete remove photos', function () {
    $photo = Photo::factory()->create();
    Storage::disk('photos')->put($photo->path, 'x');

    Livewire::actingAs(userWithRole(PermissionCatalog::ROLE_MODERATOR))
        ->test(Index::class)
        ->call('delete', $photo->id)
        ->assertForbidden();

    Livewire::actingAs(userWithRole(PermissionCatalog::ROLE_ADMIN))
        ->test(Index::class)
        ->call('delete', $photo->id);

    expect(Photo::find($photo->id))->toBeNull()
        ->and(Photo::withTrashed()->find($photo->id))->not->toBeNull();
    Storage::disk('photos')->assertMissing($photo->path);
});

it('feeds only published photos to the projector screen', function () {
    $visible = Photo::factory()->create();
    Photo::factory()->hidden()->create();

    $slides = Livewire::test(Screen::class)->call('fetchSlides')->effects['returns'][0];

    expect($slides)->toHaveCount(1)
        ->and($slides[0]['id'])->toBe($visible->id);
});

it('creates an admin from the console', function () {
    $this->artisan('convivio:admin', ['email' => 'Admin@Example.com', '--no-interaction' => true])
        ->assertSuccessful();

    $admin = User::where('email', 'admin@example.com')->firstOrFail();

    expect($admin->can(PermissionCatalog::PHOTOS_DELETE))->toBeTrue()
        ->and($admin->hasVerifiedEmail())->toBeTrue();
});
