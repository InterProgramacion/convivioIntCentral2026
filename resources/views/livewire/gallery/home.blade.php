@php
    $eventDate = \Illuminate\Support\Carbon::parse(config('convivio.event_date'));
@endphp

<div
    x-data="{ viewer: null }"
    x-on:keydown.escape.window="viewer = null"
    class="relative"
>
    {{-- Hero --}}
    <header class="relative overflow-hidden bg-linear-to-b from-night-soft to-night">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 opacity-40 [background:radial-gradient(circle_at_20%_10%,var(--color-festive)_0,transparent_35%),radial-gradient(circle_at_85%_30%,var(--color-primary)_0,transparent_40%)]"></div>

        <div class="relative mx-auto flex max-w-5xl flex-col items-center gap-6 px-6 pt-14 pb-10 text-center sm:pt-20">
            <p class="text-sm font-medium tracking-[0.25em] text-festive uppercase">InterPort</p>

            <h1 class="text-4xl font-semibold tracking-tight sm:text-6xl">
                {{ config('convivio.event_name') }}
            </h1>

            <p class="text-lg text-white/80">
                {{ $eventDate->translatedFormat('l j \d\e F') }}
            </p>

            <p class="max-w-xl text-white/70">
                {{ __('Comparte tus fotos del convivio y míralas aparecer aquí en vivo.') }}
            </p>

            <div class="flex flex-wrap items-center justify-center gap-3">
                <flux:modal.trigger name="invitation">
                    <flux:button icon="play" variant="ghost" class="text-white!">
                        {{ __('Ver invitación') }}
                    </flux:button>
                </flux:modal.trigger>
            </div>
        </div>
    </header>

    {{-- Subida --}}
    <section class="mx-auto max-w-5xl px-4 sm:px-6">
        @if ($this->canUpload)
            <livewire:gallery.uploader :token="$this->uploadToken" />
        @else
            <div class="my-6 rounded-cmms border border-white/10 bg-white/5 p-4 text-center text-sm text-white/70">
                {{ __('Para subir fotos, escanea el código QR del evento.') }}
            </div>
        @endif
    </section>

    {{-- Galería en vivo --}}
    <section class="mx-auto max-w-7xl px-3 pb-20 sm:px-6" wire:poll.15s.visible>
        <div class="mb-4 flex items-baseline justify-between px-1">
            <h2 class="text-xl font-semibold">{{ __('Galería') }}</h2>
            <p class="text-sm text-white/60" data-test="photo-count">
                {{ trans_choice(':count foto|:count fotos', $this->totalPhotos, ['count' => $this->totalPhotos]) }}
            </p>
        </div>

        @if ($this->photos->isEmpty())
            <div class="flex flex-col items-center gap-3 rounded-cmms border border-dashed border-white/15 px-6 py-16 text-center">
                <flux:icon.camera class="size-10 text-festive" />
                <p class="font-medium">{{ __('Todavía no hay fotos') }}</p>
                <p class="text-sm text-white/60">{{ __('¡Sé la primera persona en compartir una!') }}</p>
            </div>
        @else
            <div class="photo-masonry">
                @foreach ($this->photos as $photo)
                    <button
                        type="button"
                        wire:key="photo-{{ $photo->id }}"
                        class="photo-in group relative mb-3 block w-full break-inside-avoid overflow-hidden rounded-cmms bg-white/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-festive"
                        x-on:click="viewer = @js(['url' => $photo->url(), 'name' => $photo->uploader_name, 'caption' => $photo->caption])"
                    >
                        <img
                            src="{{ $photo->thumbUrl() }}"
                            alt="{{ $photo->caption ?? __('Foto del convivio') }}"
                            loading="lazy"
                            @if ($photo->width && $photo->height) width="{{ $photo->width }}" height="{{ $photo->height }}" @endif
                            class="h-auto w-full transition duration-300 group-hover:scale-[1.03]"
                        >
                        @if ($photo->uploader_name || $photo->caption)
                            <span class="absolute inset-x-0 bottom-0 bg-linear-to-t from-black/70 to-transparent p-2 pt-6 text-start text-xs text-white/90">
                                {{ $photo->caption ?? $photo->uploader_name }}
                            </span>
                        @endif
                    </button>
                @endforeach
            </div>

            @if ($this->totalPhotos > $this->photos->count())
                <div class="mt-6 flex justify-center">
                    <flux:button wire:click="loadMore" variant="ghost" class="text-white!">
                        {{ __('Ver más fotos') }}
                    </flux:button>
                </div>
            @endif
        @endif
    </section>

    {{-- Visor de foto --}}
    <template x-teleport="body">
        <div
            x-show="viewer"
            x-transition.opacity
            x-on:click.self="viewer = null"
            class="fixed inset-0 z-50 flex flex-col items-center justify-center gap-3 bg-black/90 p-4"
            role="dialog"
            aria-modal="true"
        >
            <button type="button" x-on:click="viewer = null" class="absolute top-3 right-3 rounded-full p-2 text-white/80 hover:text-white" aria-label="{{ __('Cerrar') }}">
                <flux:icon.x-mark class="size-7" />
            </button>
            <img x-bind:src="viewer?.url" alt="" class="max-h-[85svh] max-w-full rounded-cmms object-contain">
            <p class="text-center text-sm text-white/80" x-show="viewer?.caption || viewer?.name">
                <span x-text="viewer?.caption"></span>
                <span x-show="viewer?.name" class="text-white/50">· <span x-text="viewer?.name"></span></span>
            </p>
        </div>
    </template>

    {{-- Invitación en video --}}
    <flux:modal name="invitation" class="w-full max-w-3xl p-0! bg-black!">
        <video controls playsinline preload="none" class="w-full rounded-cmms bg-black">
            <source src="{{ asset(config('convivio.invitation_video')) }}" type="video/mp4">
            {{ __('Tu navegador no puede reproducir este video.') }}
        </video>
    </flux:modal>
</div>
