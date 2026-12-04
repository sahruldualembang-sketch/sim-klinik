<x-app-layout>
    <x-slot name="title">Tambah Pengguna</x-slot>

    <x-page-header title="Tambah Pengguna" subtitle="Buat akun staf baru dan tentukan perannya.">
        <x-slot name="actions"><a href="{{ route('users.index') }}" class="btn-secondary"><x-icon name="arrow-left" class="h-4 w-4" /> Kembali</a></x-slot>
    </x-page-header>

    @include('users._form')
</x-app-layout>