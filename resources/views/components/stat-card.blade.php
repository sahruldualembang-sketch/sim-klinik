@props([
    'label',
    'value',
    'hint' => null,
    'icon' => 'chart',
    'variant' => 'white',
    'trend' => null,
    'trendType' => 'up',
    'trendLabel' => null,
])

@php
    $isPrimary = $variant === 'primary';
@endphp

<div {{ $attributes->merge(['class' => 'stat-card '.($isPrimary ? 'border-primary-600 bg-primary-600 text-white' : '')]) }}>
    <div class="flex items-start justify-between gap-3">
        <span class="grid h-10 w-10 place-items-center rounded-xl {{ $isPrimary ? 'bg-white/15 text-white' : 'bg-[#f2f3f9] text-ink/70' }}">
            <x-icon :name="$icon" class="h-[18px] w-[18px]" />
        </span>
        @if ($trend)
            <span class="badge {{ $isPrimary ? 'bg-white/20 text-white' : ($trendType === 'down' ? 'bg-red-50 text-red-600' : 'bg-emerald-50 text-emerald-600') }}">
                <x-icon :name="$trendType === 'down' ? 'arrow-down-left' : 'arrow-up-right'" class="h-2.5 w-2.5" />
                {{ $trend }}
            </span>
        @endif
    </div>

    <p class="mt-4 text-[11px] font-semibold {{ $isPrimary ? 'text-white/70' : 'text-muted' }}">{{ $label }}</p>
    <p class="mt-1 text-[26px] font-extrabold leading-none tracking-[-0.04em] {{ $isPrimary ? 'text-white' : 'text-ink' }}">{{ $value }}</p>
    @if ($hint)
        <p class="mt-2 text-[10.5px] font-medium {{ $isPrimary ? 'text-white/55' : 'text-faint' }}">
            {{ $hint }}
            @if ($trendLabel)
                <span class="font-bold {{ $isPrimary ? 'text-white/80' : 'text-ink/60' }}">{{ $trendLabel }}</span>
            @endif
        </p>
    @endif
</div>