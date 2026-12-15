<?php

use App\Domain\Photos\Support\EventQrCode;
use App\Domain\Shared\Permissions\PermissionCatalog;
use App\Models\User;
use Database\Seeders\PermissionSeeder;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    config(['convivio.public_url' => 'http://192.168.6.3:8000/', 'convivio.upload_token' => 'abc123']);
});

it('encodes the public url with the event token', function () {
    expect(app(EventQrCode::class)->url())->toBe('http://192.168.6.3:8000/?e=abc123')
        ->and(app(EventQrCode::class)->displayUrl())->toBe('192.168.6.3:8000/?e=abc123');
});

it('falls back to the app url without a token', function () {
    config(['convivio.public_url' => null, 'convivio.upload_token' => null, 'app.url' => 'https://convivio.test']);

    expect(app(EventQrCode::class)->url())->toBe('https://convivio.test/');
});

it('renders a valid svg', function () {
    expect(app(EventQrCode::class)->svg())->toStartWith('<svg')->toContain('</svg>');
});

it('shows the printable poster to admins', function () {
    $admin = tap(User::factory()->create(), fn (User $u) => $u->assignRole(PermissionCatalog::ROLE_ADMIN));

    $this->actingAs($admin)
        ->get(route('admin.qr'))
        ->assertOk()
        ->assertSee('http://192.168.6.3:8000/?e=abc123')
        ->assertSee('<svg', false);
});

it('downloads the qr as svg', function () {
    $admin = tap(User::factory()->create(), fn (User $u) => $u->assignRole(PermissionCatalog::ROLE_MODERATOR));

    $this->actingAs($admin)
        ->get(route('admin.qr.download'))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/svg+xml')
        ->assertDownload('convivio-2026-qr.svg');
});

it('keeps the qr page away from users without permission', function () {
    $this->actingAs(User::factory()->create())->get(route('admin.qr'))->assertForbidden();
    $this->actingAs(User::factory()->create())->get(route('admin.qr.download'))->assertForbidden();
});

it('shows the qr on the projector screen', function () {
    $this->get(route('screen'))->assertOk()->assertSee('<svg', false);
});
