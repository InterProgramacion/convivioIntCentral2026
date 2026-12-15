<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4 print:hidden">
        <div>
            <flux:heading size="xl" level="1">{{ __('Código QR del evento') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Imprímelo y colócalo en las mesas, o proyéctalo. Lleva a los invitados directo a subir sus fotos.') }}</flux:text>
        </div>

        <div class="flex gap-2">
            <flux:button icon="printer" variant="primary" x-on:click="window.print()">{{ __('Imprimir póster') }}</flux:button>
            <flux:button icon="arrow-down-tray" :href="route('admin.qr.download')">{{ __('Descargar QR (SVG)') }}</flux:button>
        </div>
    </div>

    <div class="flex flex-col gap-3 print:hidden">
        @if ($usesLocalhost)
            <flux:callout variant="warning" icon="exclamation-triangle" :heading="__('El QR apunta a localhost')">
                <flux:callout.text>{{ __('Los celulares no pueden abrir localhost. Configura CONVIVIO_PUBLIC_URL con la IP de tu red o el dominio de producción.') }}</flux:callout.text>
            </flux:callout>
        @endif

        @unless ($requiresToken)
            <flux:callout variant="secondary" icon="information-circle" :heading="__('Subida abierta')">
                <flux:callout.text>{{ __('No hay código del evento (CONVIVIO_UPLOAD_TOKEN): cualquiera con el enlace puede subir fotos.') }}</flux:callout.text>
            </flux:callout>
        @endunless

        @unless ($uploadsOpen)
            <flux:callout variant="danger" icon="lock-closed" :heading="__('Las subidas están cerradas')">
                <flux:callout.text>{{ __('El QR abre el muro, pero nadie puede subir fotos (CONVIVIO_UPLOADS_OPEN=false).') }}</flux:callout.text>
            </flux:callout>
        @endunless

        <div class="flex items-center gap-2 text-sm">
            <flux:text>{{ __('Enlace del QR:') }}</flux:text>
            <a href="{{ $url }}" target="_blank" class="font-mono text-sm text-primary underline break-all" data-test="qr-url">{{ $url }}</a>
        </div>
    </div>

    {{-- Póster --}}
    <div class="flex justify-center">
        <article class="qr-poster wall-board relative w-full max-w-xl overflow-hidden rounded-sm font-jakarta text-paper shadow-xl print:max-w-none print:shadow-none">
            <div class="christmas-lights w-full border-t-2 border-stone-800" aria-hidden="true">
                @for ($i = 0; $i < 14; $i++)
                    <div class="light-bulb"></div>
                @endfor
            </div>

            <div class="flex flex-col items-center px-8 pt-6 pb-10 text-center">
                <span class="mb-3 inline-flex items-center gap-2 rounded-full border border-kraft/50 bg-berry px-4 py-1 text-xs font-bold tracking-wider uppercase">
                    🎄 {{ config('convivio.event_name') }}
                </span>

                <h2 class="font-hand text-5xl leading-none font-bold drop-shadow-md sm:text-6xl">{{ __('Muro Navideño del Convivio') }}</h2>
                <p class="mt-2 text-base font-medium text-kraft">{{ __('¡Escanea y pega tu foto en el muro!') }}</p>

                <div class="polaroid relative mt-8 bg-paper p-4 pb-5" style="--tilt: -1.5deg">
                    <div class="washi-tape"></div>
                    <div class="size-64 sm:size-72 [&>svg]:size-full">{!! $svg !!}</div>
                    <p class="mt-3 font-hand text-2xl text-stone-800">{{ __('Apunta tu cámara aquí') }} 📸</p>
                </div>

                <ol class="mt-8 grid w-full grid-cols-3 gap-3 text-sm">
                    <li class="rounded-xl bg-white/10 p-3"><span class="block text-2xl" aria-hidden="true">📱</span>{{ __('Escanea con la cámara') }}</li>
                    <li class="rounded-xl bg-white/10 p-3"><span class="block text-2xl" aria-hidden="true">📸</span>{{ __('Toma o elige tu foto') }}</li>
                    <li class="rounded-xl bg-white/10 p-3"><span class="block text-2xl" aria-hidden="true">✨</span>{{ __('¡Aparece en el muro!') }}</li>
                </ol>

                <p class="mt-6 font-mono text-xs text-paper/60">{{ $displayUrl }}</p>
            </div>
        </article>
    </div>
</div>
