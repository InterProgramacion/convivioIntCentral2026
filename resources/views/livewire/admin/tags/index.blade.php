<div class="flex flex-col gap-6">
    <div>
        <flux:heading size="xl" level="1">{{ __('Etiquetas') }}</flux:heading>
        <flux:text class="mt-1">{{ __('Las etiquetas que los invitados eligen al subir una foto. Solo las activas aparecen en el formulario.') }}</flux:text>
    </div>

    <form wire:submit="save" class="flex flex-col gap-3 rounded-cmms border border-zinc-200 bg-white p-4 sm:flex-row sm:items-end dark:border-zinc-700 dark:bg-zinc-900">
        <flux:input wire:model="name" :label="$editingId ? __('Editar etiqueta') : __('Nueva etiqueta')" :placeholder="__('Ej. Brindis')" maxlength="30" class="sm:max-w-xs" />
        <flux:input wire:model="emoji" :label="__('Emoji (opcional)')" placeholder="🥂" maxlength="16" class="sm:max-w-32" />

        <div class="flex gap-2">
            <flux:button type="submit" variant="primary" :icon="$editingId ? 'check' : 'plus'">
                {{ $editingId ? __('Guardar') : __('Agregar') }}
            </flux:button>
            @if ($editingId)
                <flux:button type="button" wire:click="cancel">{{ __('Cancelar') }}</flux:button>
            @endif
        </div>
    </form>

    @if ($this->tags->isEmpty())
        <div class="flex flex-col items-center gap-2 rounded-cmms border border-dashed border-zinc-300 py-16 text-center dark:border-zinc-700">
            <flux:icon.tag class="size-10 text-zinc-400" />
            <flux:heading>{{ __('No hay etiquetas') }}</flux:heading>
            <flux:text>{{ __('Sin etiquetas, el formulario de subida no muestra el paso para elegir una.') }}</flux:text>
        </div>
    @else
        <div class="overflow-hidden rounded-cmms border border-zinc-200 dark:border-zinc-700">
            @foreach ($this->tags as $tag)
                <div wire:key="tag-{{ $tag->id }}" @class([
                    'flex flex-wrap items-center gap-3 bg-white px-4 py-3 dark:bg-zinc-900',
                    'border-t border-zinc-200 dark:border-zinc-700' => ! $loop->first,
                    'opacity-60' => ! $tag->is_active,
                ])>
                    <div class="flex flex-col">
                        <flux:button size="xs" variant="ghost" icon="chevron-up" wire:click="move({{ $tag->id }}, 'up')" :disabled="$loop->first" :aria-label="__('Subir')" />
                        <flux:button size="xs" variant="ghost" icon="chevron-down" wire:click="move({{ $tag->id }}, 'down')" :disabled="$loop->last" :aria-label="__('Bajar')" />
                    </div>

                    <div class="min-w-0 flex-1">
                        <p class="font-semibold">{{ $tag->label() }} {{ $tag->emoji }}</p>
                        <p class="text-xs text-zinc-500">
                            {{ trans_choice(':count foto|:count fotos', $tag->photos_count, ['count' => $tag->photos_count]) }}
                        </p>
                    </div>

                    <flux:badge size="sm" :color="$tag->is_active ? 'green' : 'zinc'">
                        {{ $tag->is_active ? __('Activa') : __('Inactiva') }}
                    </flux:badge>

                    <div class="flex gap-1">
                        <flux:button size="xs" icon="pencil-square" wire:click="edit({{ $tag->id }})">{{ __('Editar') }}</flux:button>
                        <flux:button size="xs" :icon="$tag->is_active ? 'eye-slash' : 'eye'" wire:click="toggle({{ $tag->id }})">
                            {{ $tag->is_active ? __('Desactivar') : __('Activar') }}
                        </flux:button>
                        <flux:button size="xs" variant="danger" icon="trash" wire:click="delete({{ $tag->id }})"
                            wire:confirm="{{ __('¿Eliminar esta etiqueta?') }}" :aria-label="__('Eliminar')" />
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
