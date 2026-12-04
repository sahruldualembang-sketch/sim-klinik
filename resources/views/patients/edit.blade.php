<x-app-layout>
    <x-slot name="title">Edit Pasien</x-slot>

    <x-page-header :title="'Edit · '.$patient->name" :subtitle="'No. RM '.$patient->no_rm.' · Perbarui data identitas dan kontak pasien.'">
        <x-slot name="actions">
            <a href="{{ route('patients.show', $patient) }}" class="btn-secondary"><x-icon name="arrow-left" class="h-4 w-4" /> Kembali</a>
        </x-slot>
    </x-page-header>

    @include('patients._form')
</x-app-layout>