<x-app-layout>
    <x-slot name="title">Tambah Pasien</x-slot>

    <x-page-header title="Tambah Pasien" subtitle="Daftarkan identitas pasien baru. Nomor RM dibuat otomatis.">
        <x-slot name="actions">
            <a href="{{ route('patients.index') }}" class="btn-secondary"><x-icon name="arrow-left" class="h-4 w-4" /> Kembali</a>
        </x-slot>
    </x-page-header>

    @include('patients._form')
</x-app-layout>