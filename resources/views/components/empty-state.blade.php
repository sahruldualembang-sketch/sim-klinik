@props(['title' => 'Belum ada data', 'description' => null, 'icon' => 'file'])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-6 py-12 text-center']) }}>
    <span class="grid h-12 w-12 place-items-center rounded-2xl bg-primary-50 text-primary-500">
        <x-icon :name="$icon" class="h-5 w-5" />
    </span>
    <p class="mt-3 text-[13px] font-extrabold text-ink">{{ $title }}</p>
    @if ($description)
        <p class="mt-1 max-w-sm text-[11.5px] font-medium leading-relaxed text-muted">{{ $description }}</p>
    @endif
    @if (isset($action))
        <div class="mt-4">{{ $action }}</div>
    @endif
</div>