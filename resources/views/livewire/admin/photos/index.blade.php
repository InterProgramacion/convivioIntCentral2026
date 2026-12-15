<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Fotos') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Publica, oculta o elimina las fotos que suben los invitados.') }}</flux:text>
        </div>

        <div class="flex gap-2">
            <flux:button :href="route('home')" target="_blank" icon="globe-alt" size="sm">{{ __('Ver galería') }}</flux:button>
            <flux:button :href="route('screen')" target="_blank" icon="tv" size="sm">{{ __('Pantalla') }}</flux:button>
        </div>
    </div>

    {{-- FilterBar --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
        <flux:input wire:model.live.debounce.400ms="search" icon="magnifying-glass" :placeholder="__('Buscar por nombre o descripción')" class="sm:max-w-xs" />

        <flux:radio.group wire:model.live="status" variant="segmented" size="sm">
            <flux:radio value="" :label="__('Todas')" />
            @foreach ($statuses as $s)
                <flux:radio :value="$s->value" :label="$s->label().' ('.($this->counts[$s->value] ?? 0).')'" />
            @endforeach
        </flux:radio.group>
    </div>

    @if ($this->photos->isEmpty())
        <div class="flex flex-col items-center gap-2 rounded-cmms border border-dashed border-zinc-300 py-16 text-center dark:border-zinc-700">
            <flux:icon.photo class="size-10 text-zinc-400" />
            <flux:heading>{{ __('No hay fotos con este filtro') }}</flux:heading>
        </div>
    @else
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6">
            @foreach ($this->photos as $photo)
                <div wire:key="admin-photo-{{ $photo->id }}" class="flex flex-col overflow-hidden rounded-cmms border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                    <a href="{{ $photo->url() }}" target="_blank" class="block aspect-square bg-zinc-100 dark:bg-zinc-800">
                        <img src="{{ $photo->thumbUrl() }}" alt="" loading="lazy" class="size-full object-cover">
                    </a>
                    <div class="flex flex-1 flex-col gap-2 p-2">
                        <div class="flex items-center justify-between gap-2">
                            <flux:badge size="sm" :color="$photo->status->color()">{{ $photo->status->label() }}</flux:badge>
                            <span class="text-xs text-zinc-500">{{ $photo->created_at?->diffForHumans() }}</span>
                        </div>
                        <p class="truncate text-sm">{{ $photo->uploader_name ?? __('Anónimo') }}</p>

                        <div class="mt-auto flex gap-1">
                            @can('photos.moderate')
                                @if ($photo->status->canTransitionTo(\App\Domain\Photos\Enums\PhotoStatus::Published))
                                    <flux:button size="xs" variant="primary" icon="eye" wire:click="publish('{{ $photo->id }}')">{{ __('Publicar') }}</flux:button>
                                @endif
                                @if ($photo->status->canTransitionTo(\App\Domain\Photos\Enums\PhotoStatus::Hidden))
                                    <flux:button size="xs" icon="eye-slash" wire:click="hide('{{ $photo->id }}')">{{ __('Ocultar') }}</flux:button>
                                @endif
                            @endcan
                            @can('photos.delete')
                                <flux:button size="xs" variant="danger" icon="trash" class="ms-auto" :aria-label="__('Eliminar')"
                                    wire:click="delete('{{ $photo->id }}')"
                                    wire:confirm="{{ __('¿Eliminar esta foto? Se borra el archivo y no se puede deshacer.') }}" />
                            @endcan
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{ $this->photos->links() }}
    @endif
</div>
