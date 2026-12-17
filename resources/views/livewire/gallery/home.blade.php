@php
    $eventDate = \Illuminate\Support\Carbon::parse(config('convivio.event_date'));
    $reactionStyles = [
        'tree' => 'bg-emerald-50 hover:bg-emerald-100 text-emerald-900 border-emerald-200',
        'toast' => 'bg-amber-50 hover:bg-amber-100 text-amber-900 border-amber-200',
        'heart' => 'bg-rose-50 hover:bg-rose-100 text-rose-900 border-rose-200',
        'laugh' => 'bg-sky-50 hover:bg-sky-100 text-sky-900 border-sky-200',
    ];
@endphp

<div
    x-data="storyViewer"
    x-on:keydown.escape.window="close()"
    x-on:keydown.arrow-right.window="open !== null && go(1)"
    x-on:keydown.arrow-left.window="open !== null && go(-1)"
    class="relative pb-28"
>
    {{-- Serie de luces --}}
    <div class="christmas-lights w-full border-t-2 border-stone-800" aria-hidden="true">
        @for ($i = 0; $i < 24; $i++)
            <div class="light-bulb"></div>
        @endfor
    </div>

    <div class="mx-auto max-w-7xl px-4 pt-6 sm:px-6">
        {{-- Cabecera --}}
        <header class="mb-10 text-center">
            <div class="mx-auto mb-5 w-fit rounded-2xl bg-paper px-5 py-3 shadow-lg">
                <img src="{{ asset('images/logo-convivio-interport.svg') }}" alt="Convivio Interport" class="h-12 w-auto sm:h-16" data-test="brand-logo">
            </div>

            <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-kraft/50 bg-berry px-4 py-1 text-xs font-bold tracking-wider text-paper uppercase shadow-md">
                <span>🎄 {{ __('Recuerdos instantáneos en vivo') }}</span>
            </div>

            <h1 class="font-hand text-5xl font-bold text-paper drop-shadow-md sm:text-6xl">
                {{ __('Muro Navideño del Convivio') }}
            </h1>

            <p class="mt-1 text-sm font-medium text-kraft sm:text-base">
                {{ __('Toma una foto, escribe tu dedicatoria y pégala en nuestro tablón festivo') }}
            </p>

            <div class="mt-4 flex flex-wrap items-center justify-center gap-x-4 gap-y-2 text-sm text-paper/80">
                <span>{{ config('convivio.event_name') }} · {{ $eventDate->translatedFormat('l j \d\e F') }}</span>
                <span class="hidden text-paper/30 sm:inline">|</span>
                <button type="button" x-on:click="$flux.modal('invitation').show()" class="inline-flex items-center gap-1.5 font-semibold text-festive underline-offset-4 hover:underline">
                    <span aria-hidden="true">▶</span> {{ __('Ver invitación') }}
                </button>
                <span class="hidden text-paper/30 sm:inline">|</span>
                <span class="rounded-full bg-white/10 px-2.5 py-0.5 text-xs font-medium text-paper" data-test="photo-count">
                    {{ trans_choice(':count foto en vivo|:count fotos en vivo', $this->totalPhotos, ['count' => $this->totalPhotos]) }}
                </span>
            </div>

            @unless ($this->canUpload)
                <p class="mt-4 text-sm text-paper/70">{{ __('Para subir fotos, escanea el código QR del evento.') }}</p>
            @endunless
        </header>

        {{-- Datos para el visor (se re-renderizan con cada actualización) --}}
        <script type="application/json" x-ref="wallData">@json($this->photos->map->toWallArray()->values())</script>

        {{-- Muro --}}
        <section wire:poll.15s.visible>
            @if ($this->photos->isEmpty())
                <div class="polaroid relative mx-auto max-w-sm bg-paper p-6 pb-8 text-center" style="--tilt: -1.5deg">
                    <div class="washi-tape"></div>
                    <p class="text-5xl" aria-hidden="true">📸</p>
                    <p class="mt-3 font-hand text-3xl text-stone-800">{{ __('Todavía no hay fotos') }}</p>
                    <p class="mt-1 text-sm text-stone-500">{{ __('¡Sé la primera persona en pegar una en el muro!') }}</p>
                </div>
            @else
                <div class="grid grid-cols-1 gap-8 pt-2 sm:grid-cols-2 sm:gap-9 lg:grid-cols-3">
                    @foreach ($this->photos as $index => $photo)
                        <article
                            wire:key="photo-{{ $photo->id }}"
                            style="--tilt: {{ $photo->tilt() }}deg"
                            class="polaroid animate-pop-in group relative flex flex-col rounded-sm bg-paper p-3.5 pb-5"
                        >
                            <div class="washi-tape"></div>

                            <button
                                type="button"
                                x-on:click="show({{ $index }})"
                                class="relative block aspect-4/3 w-full cursor-zoom-in overflow-hidden border border-stone-200 bg-stone-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-berry"
                                aria-label="{{ __('Ver foto de :name', ['name' => $photo->uploader_name ?? __('un invitado')]) }}"
                            >
                                <img
                                    src="{{ $photo->thumbUrl() }}"
                                    alt=""
                                    loading="lazy"
                                    class="size-full object-cover transition-transform duration-500 group-hover:scale-105"
                                >
                                @if ($photo->tag)
                                    <span class="absolute top-2 right-2 rounded-full bg-black/55 px-2 py-0.5 text-[10px] font-semibold text-paper backdrop-blur-xs">
                                        {{ $photo->tagLabel() }}
                                    </span>
                                @endif
                            </button>

                            <div class="flex flex-1 flex-col justify-between px-1 pt-3.5">
                                @if ($photo->caption)
                                    <p class="mb-2 font-hand text-2xl leading-snug text-stone-800">“{{ $photo->caption }}”</p>
                                @endif

                                <div class="mb-2.5 flex items-center justify-between gap-2 border-b border-stone-200/80 pb-2.5 text-xs text-stone-500">
                                    <span class="truncate font-bold text-berry">— {{ $photo->uploader_name ?? __('Invitado navideño') }}</span>
                                    <span class="shrink-0">{{ $photo->published_at?->diffForHumans() }}</span>
                                </div>

                                <div class="grid grid-cols-4 gap-1.5">
                                    @foreach ($reactionTypes as $type)
                                        @php($mine = in_array($photo->id.':'.$type->value, $this->myReactions, true))
                                        <button
                                            type="button"
                                            wire:click="react('{{ $photo->id }}', '{{ $type->value }}')"
                                            aria-pressed="{{ $mine ? 'true' : 'false' }}"
                                            class="flex items-center justify-center gap-1 rounded-xl border px-2 py-1.5 text-xs font-bold transition active:scale-90 {{ $reactionStyles[$type->value] }} {{ $mine ? 'ring-2 ring-offset-1 ring-current' : '' }}"
                                        >
                                            <span aria-hidden="true">{{ $type->emoji() }}</span>
                                            <span>{{ $photo->{$type->column()} }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if ($this->totalPhotos > $this->photos->count())
                    <div class="mt-12 flex justify-center">
                        <button type="button" wire:click="loadMore" class="rounded-full border-2 border-kraft bg-pine-dark px-6 py-2.5 text-sm font-bold text-paper shadow-lg transition hover:bg-berry">
                            {{ __('Ver más fotos') }}
                        </button>
                    </div>
                @endif
            @endif
        </section>
    </div>

    {{-- Subida (botón flotante + modal) --}}
    @if ($this->canUpload)
        <livewire:gallery.uploader :token="$this->uploadToken" />
    @endif

    {{-- Visor tipo historias --}}
    <template x-teleport="body">
        <div
            x-show="open !== null"
            x-transition.opacity
            x-on:click.self="close()"
            x-on:touchstart="touchStart($event)"
            x-on:touchend="touchEnd($event)"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/90 p-4 backdrop-blur-md"
            role="dialog"
            aria-modal="true"
            x-cloak
        >
            <div class="relative w-full max-w-md overflow-hidden rounded-2xl border-2 border-kraft bg-pine-dark shadow-2xl" x-show="current">
                {{-- Progreso --}}
                <div class="absolute inset-x-0 top-0 z-20 h-24 bg-black/45 p-3">
                    <div class="h-1 overflow-hidden rounded-full bg-white/30">
                        <div class="h-full rounded-full bg-festive transition-all" x-bind:style="`width: ${((open ?? 0) + 1) / items.length * 100}%`"></div>
                    </div>
                </div>

                {{-- Autor --}}
                <div class="absolute inset-x-4 top-7 z-20 flex items-center justify-between text-white">
                    <div class="flex min-w-0 items-center gap-2.5">
                        <div class="flex size-9 shrink-0 items-center justify-center rounded-full bg-festive text-sm font-bold text-pine-dark shadow" x-text="(current?.author || '?').charAt(0).toUpperCase()"></div>
                        <div class="min-w-0">
                            <p class="truncate text-sm leading-tight font-bold drop-shadow" x-text="current?.author || '{{ __('Invitado navideño') }}'"></p>
                            <p class="text-[11px] text-festive drop-shadow" x-text="[current?.time, current?.tag].filter(Boolean).join(' • ')"></p>
                        </div>
                    </div>
                    <button type="button" x-on:click="close()" class="flex size-9 shrink-0 items-center justify-center rounded-full bg-black/50 font-bold text-white hover:bg-black/80" aria-label="{{ __('Cerrar') }}">✕</button>
                </div>

                {{-- Foto --}}
                <div class="relative flex aspect-4/5 items-center justify-center bg-black">
                    <img x-bind:src="current?.url" alt="" class="size-full object-contain">
                    <button type="button" x-on:click="go(-1)" class="absolute inset-y-0 left-0 z-10 w-1/3 cursor-pointer" aria-label="{{ __('Anterior') }}"></button>
                    <button type="button" x-on:click="go(1)" class="absolute inset-y-0 right-0 z-10 w-1/3 cursor-pointer" aria-label="{{ __('Siguiente') }}"></button>
                </div>

                {{-- Mensaje y reacciones --}}
                <div class="bg-pine-dark p-4 text-paper">
                    <p class="mb-3 text-sm font-medium text-paper" x-show="current?.message" x-text="current?.message"></p>
                    <div class="flex items-center justify-between gap-2">
                        @foreach ($reactionTypes as $type)
                            <button
                                type="button"
                                x-on:click="react('{{ $type->value }}')"
                                class="flex flex-1 items-center justify-center gap-1 rounded-xl border border-white/20 bg-white/10 px-2 py-1.5 text-xs font-bold text-white transition hover:bg-white/20 active:scale-90"
                            >
                                <span aria-hidden="true">{{ $type->emoji() }}</span>
                                <span x-text="current?.reactions.{{ $type->value }} ?? 0"></span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </template>

    {{-- Invitación en video --}}
    <flux:modal name="invitation" class="w-full max-w-3xl bg-black! p-0!">
        <video controls playsinline preload="none" class="w-full rounded-cmms bg-black">
            <source src="{{ asset(config('convivio.invitation_video')) }}" type="video/mp4">
            {{ __('Tu navegador no puede reproducir este video.') }}
        </video>
    </flux:modal>
</div>
