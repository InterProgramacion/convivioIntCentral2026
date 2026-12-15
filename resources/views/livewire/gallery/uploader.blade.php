<div x-data="photoUploader({ maxSide: {{ (int) config('convivio.max_photo_side') }}, thumbSide: 640, defaultTag: @js($tags->first()?->slug) })">
    {{-- Botón flotante --}}
    <button
        type="button"
        x-on:click="openModal()"
        class="fixed right-6 bottom-6 z-40 flex items-center gap-2.5 rounded-full border-2 border-kraft bg-linear-to-r from-red-700 to-red-600 px-5 py-3.5 text-base font-bold text-paper shadow-2xl transition hover:scale-105 active:scale-95"
        data-test="open-uploader"
    >
        <span>{{ __('Subir mi foto') }}</span>
        <span class="text-xl" aria-hidden="true">📸</span>
    </button>

    {{-- Modal de subida --}}
    <div
            x-show="open"
            x-transition.opacity
            x-on:keydown.escape.window="closeModal()"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4 backdrop-blur-sm"
            role="dialog"
            aria-modal="true"
            aria-labelledby="upload-title"
            x-cloak
        >
            <div class="animate-pop-in w-full max-w-lg overflow-hidden rounded-3xl border border-slate-100 bg-white font-jakarta text-slate-900 shadow-2xl" x-on:click.outside="closeModal()">
                <div class="flex items-center justify-between bg-linear-to-r from-red-700 via-red-600 to-emerald-800 px-6 py-4 text-white">
                    <div>
                        <h3 id="upload-title" class="text-lg font-bold">{{ __('Comparte tu momento navideño') }} 🎄</h3>
                        <p class="text-xs text-white/80">
                            {{ $needsApproval ? __('Aparecerá en el muro cuando la aprueben') : __('Aparecerá al instante en el muro del convivio') }}
                        </p>
                    </div>
                    <button type="button" x-on:click="closeModal()" class="flex size-8 items-center justify-center rounded-full bg-white/15 font-bold text-white transition hover:bg-white/25" aria-label="{{ __('Cerrar') }}">✕</button>
                </div>

                <form x-on:submit.prevent="submit()" class="max-h-[82vh] space-y-4 overflow-y-auto p-6">
                    {{-- 1. Foto --}}
                    <div>
                        <span class="mb-2 block text-xs font-bold tracking-wider text-slate-500 uppercase">1. {{ __('Elige o toma una foto') }}</span>

                        <div class="grid grid-cols-2 gap-3">
                            <label class="flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-emerald-400 bg-emerald-50/60 p-3 text-center transition hover:bg-emerald-50">
                                <span class="mb-1 text-2xl" aria-hidden="true">📱</span>
                                <span class="text-xs font-bold text-emerald-900">{{ __('Desde mi teléfono') }}</span>
                                <span class="text-[11px] text-emerald-700">{{ __('Cámara o galería') }}</span>
                                <input type="file" accept="image/*" class="sr-only" x-on:change="pick($event.target.files[0]); $event.target.value = ''" data-test="photo-input">
                            </label>

                            <div class="relative flex h-28 items-center justify-center overflow-hidden rounded-2xl border border-slate-200 bg-slate-100">
                                <template x-if="preview">
                                    <img x-bind:src="preview" alt="" class="size-full object-cover">
                                </template>
                                <span x-show="!preview" class="text-3xl text-slate-300" aria-hidden="true">🖼️</span>
                                <span class="absolute right-1.5 bottom-1.5 rounded-full bg-black/60 px-2 py-0.5 text-[10px] text-white">{{ __('Vista previa') }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- 2. Nombre --}}
                    <div>
                        <label for="guest-name" class="mb-1 block text-xs font-bold tracking-wider text-slate-500 uppercase">2. {{ __('Tu nombre o mesa') }}</label>
                        <input
                            id="guest-name"
                            type="text"
                            x-model="name"
                            maxlength="60"
                            required
                            autocomplete="given-name"
                            placeholder="{{ __('Ej. Sofía M. - Mesa 4') }}"
                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm outline-none focus:border-red-500 focus:ring-2 focus:ring-red-500"
                        >
                    </div>

                    {{-- 3. Dedicatoria --}}
                    <div>
                        <label for="guest-message" class="mb-1 block text-xs font-bold tracking-wider text-slate-500 uppercase">3. {{ __('Dedicatoria o mensaje corto') }}</label>
                        <input
                            id="guest-message"
                            type="text"
                            x-model="caption"
                            maxlength="85"
                            placeholder="{{ __('¡Feliz Navidad a todo el equipo!') }} 🥂✨"
                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm outline-none focus:border-red-500 focus:ring-2 focus:ring-red-500"
                        >
                    </div>

                    {{-- 4. Etiqueta (se administran en el panel) --}}
                    @if ($tags->isNotEmpty())
                    <div>
                        <span class="mb-1.5 block text-xs font-bold tracking-wider text-slate-500 uppercase">4. {{ __('Elige una etiqueta') }}</span>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($tags as $tag)
                                <button
                                    type="button"
                                    x-on:click="tag = @js($tag->slug)"
                                    x-bind:aria-pressed="tag === @js($tag->slug)"
                                    x-bind:class="tag === @js($tag->slug) ? 'bg-red-600 text-white border-red-600' : 'bg-slate-100 text-slate-700 border-slate-200 hover:bg-slate-200'"
                                    class="rounded-full border px-3 py-1.5 text-xs font-semibold transition"
                                >
                                    {{ $tag->label() }} {{ $tag->emoji }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    {{-- Estado --}}
                    <div x-show="busy" class="space-y-1">
                        <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full bg-linear-to-r from-emerald-600 to-teal-700 transition-all" x-bind:style="`width: ${progress}%`"></div>
                        </div>
                        <p class="text-xs text-slate-500" x-text="status"></p>
                    </div>
                    <p x-show="error" x-text="error" class="rounded-xl bg-red-50 px-3 py-2 text-sm font-medium text-red-700" role="alert"></p>

                    <div class="pt-2">
                        <button
                            type="submit"
                            x-bind:disabled="busy"
                            class="w-full rounded-2xl bg-linear-to-r from-emerald-600 to-teal-700 py-3.5 text-sm font-bold text-white shadow-lg transition hover:from-emerald-700 hover:to-teal-800 active:scale-[0.98] disabled:opacity-60"
                        >
                            <span x-show="!busy">{{ __('Publicar en el muro') }} 🚀</span>
                            <span x-show="busy">{{ __('Publicando…') }}</span>
                        </button>
                    </div>
                </form>
            </div>
    </div>
</div>
