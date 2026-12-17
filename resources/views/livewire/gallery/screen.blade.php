<div
    x-data="photoScreen(@js($slides), { interval: 7000, refresh: 15000 })"
    class="relative flex h-svh w-full flex-col"
>
    <div class="christmas-lights w-full shrink-0 border-t-2 border-stone-800" aria-hidden="true">
        @for ($i = 0; $i < 32; $i++)
            <div class="light-bulb"></div>
        @endfor
    </div>

    <div class="flex shrink-0 items-center justify-between px-10 pt-4">
        <div class="flex items-center gap-6">
            <div class="rounded-2xl bg-paper px-4 py-2 shadow-lg">
                <img src="{{ asset('images/logo-convivio-interport.svg') }}" alt="Convivio Interport" class="h-14 w-auto">
            </div>
            <h1 class="font-hand text-5xl font-bold drop-shadow-md">{{ __('Muro Navideño del Convivio') }}</h1>
        </div>
        <div class="flex items-center gap-4">
            <span class="rounded-full bg-white/10 px-4 py-1.5 text-lg font-medium"><span x-text="slides.length"></span> {{ __('fotos en vivo') }}</span>
        </div>
    </div>

    <div class="relative min-h-0 flex-1">
        <template x-for="(slide, index) in slides" :key="slide.id">
            <div
                x-show="index === current"
                x-transition:enter="transition duration-700"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:leave="transition duration-500"
                x-transition:leave-end="opacity-0"
                class="absolute inset-0 flex items-center justify-center py-8 pr-56 pl-8"
            >
                <figure
                    class="polaroid relative flex max-h-full flex-col rounded-sm bg-paper p-5 pb-6"
                    x-bind:style="`--tilt: ${index % 2 ? 1.5 : -1.5}deg`"
                >
                    <div class="washi-tape"></div>
                    <img x-bind:src="slide.url" alt="" class="max-h-[58svh] w-auto max-w-[calc(100vw-20rem)] border border-stone-200 object-contain">
                    <figcaption class="max-w-[calc(100vw-20rem)] px-2 pt-4 text-stone-800">
                        <p x-show="slide.message" class="font-hand text-4xl leading-tight" x-text="`“${slide.message}”`"></p>
                        <div class="mt-2 flex items-center justify-between gap-6 text-xl">
                            <span class="font-bold text-berry" x-text="`— ${slide.author || '{{ __('Invitado navideño') }}'}`"></span>
                            <span class="text-stone-500" x-text="slide.tag"></span>
                        </div>
                    </figcaption>
                </figure>
            </div>
        </template>

        {{-- QR permanente para que el salón se sume al muro --}}
        <div class="polaroid absolute right-8 bottom-8 z-10 bg-paper p-3 pb-2 text-center" style="--tilt: 2deg" wire:ignore>
            <div class="washi-tape"></div>
            <div class="size-40 [&>svg]:size-full">{!! $qrSvg !!}</div>
            <p class="mt-1 font-hand text-2xl leading-tight text-berry">{{ __('¡Sube tu foto!') }}</p>
        </div>

        <div x-show="!slides.length" class="flex h-full flex-col items-center justify-center text-center">
            <p class="text-7xl" aria-hidden="true">📸</p>
            <p class="mt-6 font-hand text-6xl">{{ __('¡El muro te espera!') }}</p>
            <p class="mt-3 text-2xl text-kraft">{{ __('Escanea el QR y comparte tus fotos') }}</p>
        </div>
    </div>
</div>
