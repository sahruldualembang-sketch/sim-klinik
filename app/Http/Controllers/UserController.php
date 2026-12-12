<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('users.view');

        $q = trim((string) $request->query('q'));
        $roleFilter = $request->query('role');
        $validRoles = Role::query()->pluck('name')->all();
        $roleFilter = in_array($roleFilter, $validRoles, true) ? $roleFilter : null;

        $users = User::query()
            ->with('roles')
            ->when($q !== '', fn ($query) => $query->where(fn ($sub) => $sub->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")))
            ->when($roleFilter, fn ($query) => $query->role($roleFilter))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $roles = Role::query()->withCount('users')->orderBy('name')->get();

        $stats = [
            'total' => User::query()->count(),
            'active' => User::query()->where('is_active', true)->count(),
            'doctors' => User::query()->role('dokter')->count(),
            'admins' => User::query()->role('admin')->count(),
        ];

        return view('users.index', compact('users', 'roles', 'stats', 'q'));
    }

    public function create()
    {
        $this->authorize('users.manage');

        // Peran farmasi disembunyikan dari dropdown (klinik tanpa apotek internal).
        $roles = Role::query()->where('name', '!=', 'farmasi')->orderBy('name')->get();

        return view('users.create', compact('roles'));
    }

    public function store(UserRequest $request)
    {
        $this->authorize('users.manage');

        $data = $request->validated();

        if (! $request->user()->hasRole('admin') && $data['role'] === 'admin') {
            abort(403, 'Hanya administrator yang dapat menetapkan peran administrator.');
        }

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'is_active' => $request->boolean('is_active'),
            'email_verified_at' => now(),
        ]);

        $user->syncRoles([$data['role']]);

        activity('pengguna')
            ->performedOn($user)
            ->causedBy($request->user())
            ->withProperties(['role' => $data['role']])
            ->log('Membuat akun pengguna baru');

        return redirect()->route('users.index')->with('success', "Akun {$user->name} berhasil dibuat.");
    }

    public function edit(User $user)
    {
        $this->authorize('users.manage');

        // Peran farmasi disembunyikan dari dropdown (klinik tanpa apotek internal).
        $roles = Role::query()->where('name', '!=', 'farmasi')->orderBy('name')->get();

        return view('users.edit', compact('user', 'roles'));
    }

    public function update(UserRequest $request, User $user)
    {
        $this->authorize('users.manage');

        $data = $request->validated();
        $newRole = $data['role'];
        $currentRole = $user->getRoleNames()->first();
        $isActive = $request->boolean('is_active');

        if (! $request->user()->hasRole('admin') && ($currentRole === 'admin' || $newRole === 'admin')) {
            abort(403, 'Hanya administrator yang dapat mengelola akun atau peran administrator.');
        }

        if ($user->id === $request->user()->id && ($newRole !== $currentRole || ! $isActive)) {
            return back()->withInput()->with('error', 'Anda tidak dapat mengubah peran atau menonaktifkan akun sendiri.');
        }

        if ($currentRole === 'admin' && ($newRole !== 'admin' || ! $isActive)) {
            $otherAdmins = User::query()->role('admin')->where('id', '!=', $user->id)->where('is_active', true)->count();
            if ($otherAdmins === 0) {
                return back()->withInput()->with('error', 'Minimal satu administrator aktif harus tetap ada.');
            }
        }

        $payload = [
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'is_active' => $isActive,
        ];

        if (! empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        $user->update($payload);
        $user->syncRoles([$newRole]);

        if (! $isActive || $newRole !== $currentRole) {
            $user->tokens()->delete();
        }

        return redirect()->route('users.index')->with('success', "Akun {$user->name} berhasil diperbarui.");
    }

    public function destroy(Request $request, User $user)
    {
        $this->authorize('users.manage');

        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        if ($user->hasRole('admin')) {
            $otherAdmins = User::query()->role('admin')->where('id', '!=', $user->id)->where('is_active', true)->count();
            if ($otherAdmins === 0) {
                return back()->with('error', 'Minimal satu administrator aktif harus tetap ada.');
            }
        }

        $user->update(['is_active' => false]);
        $user->tokens()->delete();

        return back()->with('success', "Akun {$user->name} telah dinonaktifkan. Riwayat audit tetap tersimpan.");
    }
}