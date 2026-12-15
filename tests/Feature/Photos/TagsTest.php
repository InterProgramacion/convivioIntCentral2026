<?php

use App\Domain\Photos\Models\Photo;
use App\Domain\Photos\Models\PhotoTag;
use App\Domain\Shared\Permissions\PermissionCatalog;
use App\Livewire\Admin\Tags\Index as AdminTags;
use App\Livewire\Gallery\Uploader;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    Storage::fake('photos', ['serve' => true, 'visibility' => 'public']);
    config(['convivio.disk' => 'photos', 'convivio.upload_token' => null]);

    $this->admin = tap(User::factory()->create(), fn (User $u) => $u->assignRole(PermissionCatalog::ROLE_ADMIN));
});

function uploadWithTag(?string $tag): array
{
    return Livewire::test(Uploader::class)
        ->call('startUpload', ['mime' => 'image/jpeg', 'size' => 1000, 'uploader_name' => 'Ana', 'tag' => $tag])
        ->effects['returns'][0];
}

it('ships with the original four tags', function () {
    expect(PhotoTag::query()->ordered()->pluck('slug')->all())
        ->toBe(['brindis', 'equipo', 'mejor_outfit', 'en_la_pista']);
});

it('lets admins open the tags page but not moderators', function () {
    $this->actingAs($this->admin)->get(route('admin.tags'))->assertOk()->assertSee('#Brindis');

    $moderator = tap(User::factory()->create(), fn (User $u) => $u->assignRole(PermissionCatalog::ROLE_MODERATOR));
    $this->actingAs($moderator)->get(route('admin.tags'))->assertForbidden();
});

it('creates a tag with a generated slug and shows it in the uploader', function () {
    Livewire::actingAs($this->admin)->test(AdminTags::class)
        ->set('name', '#Foto Grupal')
        ->set('emoji', '📸')
        ->call('save')
        ->assertHasNoErrors();

    $tag = PhotoTag::query()->where('slug', 'foto_grupal')->firstOrFail();
    expect($tag->label())->toBe('#Foto Grupal')
        ->and($tag->emoji)->toBe('📸');

    Livewire::test(Uploader::class)->assertSee('#Foto Grupal');
    expect(uploadWithTag('foto_grupal')['ok'])->toBeTrue();
});

it('keeps the slug when a tag is renamed', function () {
    $tag = PhotoTag::query()->where('slug', 'brindis')->firstOrFail();

    Livewire::actingAs($this->admin)->test(AdminTags::class)
        ->call('edit', $tag->id)
        ->set('name', 'Salud')
        ->call('save');

    expect($tag->fresh()->slug)->toBe('brindis')
        ->and($tag->fresh()->label())->toBe('#Salud');

    $photo = Photo::factory()->create(['tag' => 'brindis']);
    expect($photo->tagLabel())->toBe('#Salud');
});

it('hides inactive tags from the uploader and rejects them', function () {
    $tag = PhotoTag::query()->where('slug', 'equipo')->firstOrFail();

    Livewire::actingAs($this->admin)->test(AdminTags::class)->call('toggle', $tag->id);

    expect($tag->fresh()->is_active)->toBeFalse();
    Livewire::test(Uploader::class)->assertDontSee('#Equipo');
    expect(uploadWithTag('equipo')['ok'])->toBeFalse()
        ->and(uploadWithTag(null)['ok'])->toBeTrue();
});

it('reorders tags', function () {
    $last = PhotoTag::query()->where('slug', 'en_la_pista')->firstOrFail();

    Livewire::actingAs($this->admin)->test(AdminTags::class)->call('move', $last->id, 'up');

    expect(PhotoTag::query()->ordered()->pluck('slug')->all())
        ->toBe(['brindis', 'equipo', 'en_la_pista', 'mejor_outfit']);
});

it('only deletes tags that no photo uses', function () {
    $used = PhotoTag::query()->where('slug', 'brindis')->firstOrFail();
    $unused = PhotoTag::query()->where('slug', 'equipo')->firstOrFail();
    Photo::factory()->create(['tag' => 'brindis']);

    Livewire::actingAs($this->admin)->test(AdminTags::class)
        ->call('delete', $used->id)
        ->call('delete', $unused->id);

    expect(PhotoTag::find($used->id))->not->toBeNull()
        ->and(PhotoTag::find($unused->id))->toBeNull();
});

it('hides the tag step when there are no active tags', function () {
    PhotoTag::query()->update(['is_active' => false]);

    Livewire::test(Uploader::class)->assertDontSee('Elige una etiqueta');
});
