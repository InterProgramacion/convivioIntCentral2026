{{-- Marca del evento con el mismo estilo de las postales de RRHH: «— CONVIVIO 2026 —». --}}
@props([
    'size' => 'md',
])

@php
    $presets = [
        'md' => ['text' => 'text-sm sm:text-base tracking-[0.3em] -me-[0.3em]', 'line' => 'w-10 sm:w-14', 'gap' => 'gap-4'],
        'lg' => ['text' => 'text-2xl tracking-[0.35em] -me-[0.35em]', 'line' => 'w-20', 'gap' => 'gap-6'],
    ];
    $sizes = $presets[$size] ?? $presets['md'];
@endphp

<div {{ $attributes->class(['inline-flex items-center text-paper', $sizes['gap']]) }} data-test="brand-lockup">
    <span class="h-0.5 rounded-full bg-current {{ $sizes['line'] }}" aria-hidden="true"></span>
    {{-- El margen derecho compensa el tracking de la última letra para que el texto quede centrado. --}}
    <span class="font-jakarta font-bold uppercase whitespace-nowrap {{ $sizes['text'] }}">
        {{ config('convivio.event_name') }}
    </span>
    <span class="h-0.5 rounded-full bg-current {{ $sizes['line'] }}" aria-hidden="true"></span>
</div>
