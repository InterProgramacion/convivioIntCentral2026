<div
    x-data="photoScreen(@js($slides), { interval: 7000, refresh: 15000 })"
    class="relative flex h-svh w-full items-center justify-center"
>
    <template x-for="(slide, index) in slides" :key="slide.id">
        <div
            x-show="index === current"
            x-transition:enter="transition duration-1000"
            x-transition:enter-start="opacity-0"
            x-transition:leave="transition duration-1000"
            x-transition:leave-end="opacity-0"
            class="absolute inset-0 flex items-center justify-center"
        >
            <img x-bind:src="slide.url" alt="" class="absolute inset-0 size-full scale-110 object-cover opacity-30 blur-2xl">
            <img x-bind:src="slide.url" alt="" class="relative max-h-full max-w-full object-contain">
            <p x-show="slide.caption || slide.name" class="absolute bottom-8 left-1/2 -translate-x-1/2 rounded-cmms bg-black/50 px-4 py-2 text-xl">
                <span x-text="slide.caption"></span>
                <span x-show="slide.name" class="text-festive" x-text="slide.caption ? '· ' + slide.name : slide.name"></span>
            </p>
        </div>
    </template>

    <div x-show="!slides.length" class="text-center">
        <p class="text-5xl font-semibold">{{ config('convivio.event_name') }}</p>
        <p class="mt-4 text-2xl text-white/70">{{ __('Escanea el QR y comparte tus fotos') }}</p>
    </div>

    <div class="absolute top-6 right-8 text-lg text-white/70">
        {{ config('convivio.event_name') }} · <span x-text="slides.length"></span> {{ __('fotos') }}
    </div>
</div>
