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
        <h1 class="font-hand text-5xl font-bold drop-shadow-md">{{ __('Muro Navideño del Convivio') }}</h1>
        <div class="flex items-center gap-4">
            <span class="rounded-full bg-white/10 px-4 py-1.5 text-lg font-medium"><span x-text="slides.length"></span> {{ __('fotos en vivo') }}</span>
            <span class="rounded-full border border-kraft/50 bg-berry px-4 py-1.5 text-lg font-bold">📸 {{ __('Escanea el QR y sube tu foto') }}</span>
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
                class="absolute inset-0 flex items-center justify-center p-8"
            >
                <figure
                    class="polaroid relative flex max-h-full flex-col rounded-sm bg-paper p-5 pb-6"
                    x-bind:style="`--tilt: ${index % 2 ? 1.5 : -1.5}deg`"
                >
                    <div class="washi-tape"></div>
                    <img x-bind:src="slide.url" alt="" class="max-h-[58svh] w-auto max-w-[80vw] border border-stone-200 object-contain">
                    <figcaption class="max-w-[80vw] px-2 pt-4 text-stone-800">
                        <p x-show="slide.message" class="font-hand text-4xl leading-tight" x-text="`“${slide.message}”`"></p>
                        <div class="mt-2 flex items-center justify-between gap-6 text-xl">
                            <span class="font-bold text-berry" x-text="`— ${slide.author || '{{ __('Invitado navideño') }}'}`"></span>
                            <span class="text-stone-500" x-text="slide.tag"></span>
                        </div>
                    </figcaption>
                </figure>
            </div>
        </template>

        <div x-show="!slides.length" class="flex h-full flex-col items-center justify-center text-center">
            <p class="text-7xl" aria-hidden="true">📸</p>
            <p class="mt-6 font-hand text-6xl">{{ __('¡El muro te espera!') }}</p>
            <p class="mt-3 text-2xl text-kraft">{{ __('Escanea el QR y comparte tus fotos') }}</p>
        </div>
    </div>
</div>
