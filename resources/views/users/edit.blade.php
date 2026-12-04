<x-app-layout>
    <x-slot name="title">Edit Pengguna</x-slot>

    <x-page-header :title="'Edit · '.$user->name" :subtitle="'Peran saat ini: '.role_label($user->getRoleNames()->first())">
        <x-slot name="actions"><a href="{{ route('users.index') }}" class="btn-secondary"><x-icon name="arrow-left" class="h-4 w-4" /> Kembali</a></x-slot>
    </x-page-header>

    @include('users._form')
</x-app-layout>