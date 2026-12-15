<div x-data="photoUploader({ maxSide: {{ (int) config('convivio.max_photo_side') }}, thumbSide: 640, defaultTag: @js($tags->first()?->slug) })">
    {{-- Botón flotante --}}
    <button
        type="button"
        x-on:click="openModal()"
        class="fixed right-4 bottom-4 z-40 flex items-center gap-2.5 rounded-full border-2 border-kraft bg-berry px-6 py-4 font-jakarta text-base font-bold text-paper shadow-xl transition hover:bg-[#7f1d1f] active:scale-95 sm:right-6 sm:bottom-6"
        data-test="open-uploader"
    >
        <span class="text-xl" aria-hidden="true">📸</span>
        <span>{{ __('Subir mi foto') }}</span>
    </button>

    {{-- Hoja de subida: abajo en el celular, centrada en pantallas grandes --}}
    <div
        x-show="open"
        x-transition.opacity
        x-on:keydown.escape.window="closeModal()"
        class="fixed inset-0 z-50 flex items-end justify-center bg-black/70 sm:items-center sm:p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="upload-title"
        x-cloak
    >
        <div
            class="animate-pop-in flex max-h-[94svh] w-full max-w-lg flex-col overflow-hidden rounded-t-2xl border-t-4 border-kraft bg-paper font-jakarta text-stone-800 shadow-2xl sm:rounded-2xl sm:border-4"
            x-on:click.outside="closeModal()"
        >
            {{-- Encabezado --}}
            <div class="flex shrink-0 items-center justify-between gap-3 bg-pine px-5 py-4 text-paper">
                <div class="min-w-0">
                    <h3 id="upload-title" class="font-hand text-3xl leading-none font-bold">{{ __('Pega tu foto en el muro') }}</h3>
                    <p class="mt-1 text-xs text-kraft">
                        {{ $needsApproval ? __('Aparecerá cuando la aprueben') : __('Aparecerá al instante en el muro') }}
                    </p>
                </div>
                <button
                    type="button"
                    x-on:click="closeModal()"
                    x-bind:disabled="busy"
                    class="flex size-11 shrink-0 items-center justify-center rounded-full bg-pine-dark text-lg font-bold text-paper transition hover:bg-black/40 disabled:opacity-40"
                    aria-label="{{ __('Cerrar') }}"
                >✕</button>
            </div>

            <form x-on:submit.prevent="submit()" class="flex min-h-0 flex-1 flex-col" novalidate>
                <div class="min-h-0 flex-1 space-y-5 overflow-y-auto px-5 py-5">
                    {{-- Foto --}}
                    <div>
                        <input
                            id="photo-input"
                            type="file"
                            accept="image/*"
                            class="sr-only"
                            x-ref="photoInput"
                            x-on:change="pick($event.target.files[0]); $event.target.value = ''"
                            data-test="photo-input"
                        >

                        <label
                            for="photo-input"
                            x-show="!preview"
                            class="flex h-48 cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-kraft bg-white text-center transition hover:border-pine hover:bg-stone-50 active:scale-[0.99]"
                        >
                            <span class="flex size-16 items-center justify-center rounded-full bg-pine text-3xl" aria-hidden="true">📷</span>
                            <span class="text-base font-bold text-pine">{{ __('Tomar o elegir una foto') }}</span>
                            <span class="text-xs text-stone-500">{{ __('Cámara o galería de tu celular') }}</span>
                        </label>

                        <div x-show="preview" class="relative overflow-hidden rounded-xl bg-pine-dark">
                            <template x-if="preview">
                                <img x-bind:src="preview" alt="{{ __('Vista previa de tu foto') }}" class="mx-auto max-h-72 w-full object-contain">
                            </template>
                            <label
                                for="photo-input"
                                x-show="!busy"
                                class="absolute right-2 bottom-2 cursor-pointer rounded-full bg-paper px-4 py-2 text-sm font-bold text-pine shadow-md transition hover:bg-white"
                            >{{ __('Cambiar foto') }}</label>
                        </div>
                    </div>

                    {{-- Nombre --}}
                    <div>
                        <label for="guest-name" class="mb-1.5 flex items-baseline justify-between text-sm font-bold text-pine">
                            <span>{{ __('Tu nombre o mesa') }}</span>
                            <span class="text-xs font-medium text-stone-500">{{ __('Obligatorio') }}</span>
                        </label>
                        <input
                            id="guest-name"
                            type="text"
                            x-model="name"
                            maxlength="60"
                            required
                            autocomplete="given-name"
                            autocapitalize="words"
                            enterkeyhint="next"
                            x-on:keydown.enter.prevent="$refs.message.focus()"
                            placeholder="{{ __('Ej. Sofía M. - Mesa 4') }}"
                            class="w-full rounded-xl border-2 border-stone-300 bg-white px-4 py-3 text-base outline-none transition placeholder:text-stone-400 focus:border-pine"
                        >
                    </div>

                    {{-- Mensaje --}}
                    <div>
                        <label for="guest-message" class="mb-1.5 flex items-baseline justify-between text-sm font-bold text-pine">
                            <span>{{ __('Mensaje') }} <span class="font-medium text-stone-500">({{ __('opcional') }})</span></span>
                            <span class="text-xs font-medium tabular-nums text-stone-500" x-text="`${caption.length}/85`"></span>
                        </label>
                        <input
                            id="guest-message"
                            type="text"
                            x-model="caption"
                            x-ref="message"
                            maxlength="85"
                            enterkeyhint="done"
                            placeholder="{{ __('¡Feliz Navidad a todo el equipo!') }}"
                            class="w-full rounded-xl border-2 border-stone-300 bg-white px-4 py-3 text-base outline-none transition placeholder:text-stone-400 focus:border-pine"
                        >
                    </div>

                    {{-- Etiqueta (se administran en el panel) --}}
                    @if ($tags->isNotEmpty())
                        <fieldset>
                            <legend class="mb-1.5 text-sm font-bold text-pine">
                                {{ __('Etiqueta') }} <span class="font-medium text-stone-500">({{ __('opcional') }})</span>
                            </legend>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($tags as $tag)
                                    <button
                                        type="button"
                                        x-on:click="tag = tag === @js($tag->slug) ? null : @js($tag->slug)"
                                        x-bind:aria-pressed="tag === @js($tag->slug)"
                                        x-bind:class="tag === @js($tag->slug) ? 'border-pine bg-pine text-paper' : 'border-stone-300 bg-white text-stone-700 hover:border-pine'"
                                        class="min-h-11 rounded-full border-2 px-4 text-sm font-semibold transition active:scale-95"
                                    >
                                        {{ $tag->label() }} {{ $tag->emoji }}
                                    </button>
                                @endforeach
                            </div>
                        </fieldset>
                    @endif
                </div>

                {{-- Pie fijo: estado y botón siempre a la vista --}}
                <div class="shrink-0 space-y-3 border-t border-stone-200 bg-paper px-5 pt-3 pb-[max(1rem,env(safe-area-inset-bottom))]">
                    <div x-show="busy" class="space-y-1.5" aria-live="polite">
                        <div class="h-2.5 overflow-hidden rounded-full bg-stone-200">
                            <div class="h-full rounded-full bg-pine transition-all" x-bind:style="`width: ${progress}%`"></div>
                        </div>
                        <p class="flex justify-between text-xs font-medium text-stone-600">
                            <span x-text="status"></span>
                            <span class="tabular-nums" x-text="`${progress}%`"></span>
                        </p>
                    </div>

                    <p x-show="error" x-text="error" class="rounded-xl border border-berry/30 bg-berry/10 px-3 py-2.5 text-sm font-semibold text-berry" role="alert"></p>

                    <button
                        type="submit"
                        x-bind:disabled="busy"
                        class="w-full rounded-xl bg-berry py-4 text-base font-bold text-paper shadow-md transition hover:bg-[#7f1d1f] active:scale-[0.98] disabled:opacity-60"
                    >
                        <span x-show="!busy">{{ __('Publicar en el muro') }}</span>
                        <span x-show="busy">{{ __('Publicando…') }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
