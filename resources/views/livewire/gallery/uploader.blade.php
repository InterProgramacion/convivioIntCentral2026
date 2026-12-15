<div
    x-data="photoUploader({ maxSide: 2560, thumbSide: 640 })"
    class="-mt-6 relative z-10 rounded-cmms border border-white/10 bg-night-soft/95 p-4 shadow-xl backdrop-blur sm:p-6"
>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end">
        <div class="flex-1">
            <flux:input
                wire:model.blur="uploaderName"
                :label="__('Tu nombre (opcional)')"
                :placeholder="__('Para que sepan quién tomó la foto')"
                maxlength="60"
                autocomplete="given-name"
            />
        </div>

        <input
            x-ref="files"
            type="file"
            accept="image/*"
            multiple
            class="hidden"
            x-on:change="handle($event.target.files); $event.target.value = ''"
            data-test="photo-input"
        >

        <flux:button
            variant="primary"
            icon="camera"
            class="w-full sm:w-auto"
            x-on:click="$refs.files.click()"
            x-bind:disabled="busy"
        >
            {{ __('Subir fotos') }}
        </flux:button>
    </div>

    @if ($needsApproval)
        <p class="mt-3 text-xs text-white/60">{{ __('Las fotos aparecen en la galería cuando un moderador las aprueba.') }}</p>
    @endif

    <ul class="mt-4 flex flex-col gap-2" x-show="items.length" x-cloak>
        <template x-for="item in items" :key="item.key">
            <li class="flex items-center gap-3 rounded-cmms bg-white/5 p-2">
                <img x-bind:src="item.preview" alt="" class="size-12 shrink-0 rounded-cmms object-cover" x-show="item.preview">
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm" x-text="item.name"></p>
                    <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-white/10" x-show="item.state === 'uploading' || item.state === 'processing'">
                        <div class="h-full bg-festive transition-all" x-bind:style="`width: ${item.progress}%`"></div>
                    </div>
                    <p class="mt-0.5 text-xs" x-bind:class="item.state === 'error' ? 'text-red-300' : 'text-white/60'" x-text="item.message"></p>
                </div>
                <span x-show="item.state === 'done'" class="text-success" aria-hidden="true">
                    <flux:icon.check-circle class="size-6" />
                </span>
                <button type="button" x-show="item.state === 'error'" x-on:click="retry(item)" class="text-xs font-medium text-festive underline">
                    {{ __('Reintentar') }}
                </button>
            </li>
        </template>
    </ul>
</div>
