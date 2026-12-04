@props(['status', 'label' => null, 'dot' => true])

@php
    $value = strtolower((string) $status);
    $map = [
        'menunggu' => ['bg-amber-50 text-amber-700', 'bg-amber-500'],
        'dipanggil' => ['bg-blue-50 text-blue-700', 'bg-blue-500'],
        'diperiksa_perawat' => ['bg-violet-50 text-violet-700', 'bg-violet-500'],
        'diperiksa_dokter' => ['bg-indigo-50 text-indigo-700', 'bg-indigo-500'],
        'menunggu_pembayaran' => ['bg-orange-50 text-orange-700', 'bg-orange-500'],
        'selesai' => ['bg-emerald-50 text-emerald-700', 'bg-emerald-500'],
        'batal' => ['bg-red-50 text-red-600', 'bg-red-500'],
        'belum_bayar' => ['bg-red-50 text-red-600', 'bg-red-500'],
        'sebagian' => ['bg-amber-50 text-amber-700', 'bg-amber-500'],
        'lunas' => ['bg-emerald-50 text-emerald-700', 'bg-emerald-500'],
        'diproses' => ['bg-blue-50 text-blue-700', 'bg-blue-500'],
        'siap' => ['bg-indigo-50 text-indigo-700', 'bg-indigo-500'],
        'diserahkan' => ['bg-emerald-50 text-emerald-700', 'bg-emerald-500'],
        'terverifikasi' => ['bg-emerald-50 text-emerald-700', 'bg-emerald-500'],
        'aktif' => ['bg-emerald-50 text-emerald-700', 'bg-emerald-500'],
        'nonaktif' => ['bg-slate-100 text-slate-500', 'bg-slate-400'],
        'lab' => ['bg-blue-50 text-blue-700', 'bg-blue-500'],
        'radiologi' => ['bg-violet-50 text-violet-700', 'bg-violet-500'],
        'tunai' => ['bg-emerald-50 text-emerald-700', 'bg-emerald-500'],
        'transfer' => ['bg-blue-50 text-blue-700', 'bg-blue-500'],
        'qris' => ['bg-violet-50 text-violet-700', 'bg-violet-500'],
        'asuransi' => ['bg-amber-50 text-amber-700', 'bg-amber-500'],
    ];
    [$classes, $dotClass] = $map[$value] ?? ['bg-slate-100 text-slate-600', 'bg-slate-400'];
    $labels = [
        'diperiksa_perawat' => 'Siap Dokter',
        'diperiksa_dokter' => 'Diperiksa Dokter',
        'menunggu_pembayaran' => 'Menunggu Bayar',
        'belum_bayar' => 'Belum Bayar',
    ];
    $text = $label ?? ($labels[$value] ?? ucfirst(str_replace('_', ' ', $value)));
@endphp

<span {{ $attributes->merge(['class' => 'badge '.$classes]) }}>
    @if ($dot)
        <span class="h-1.5 w-1.5 rounded-full {{ $dotClass }}"></span>
    @endif
    {{ $text }}
</span>