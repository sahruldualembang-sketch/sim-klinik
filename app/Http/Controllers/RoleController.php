<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()->can('roles.manage'), 403);

        $roles = Role::query()->withCount('users')
            // Peran farmasi disembunyikan: klinik tanpa apotek internal.
            // Peran + permission tetap ada di database/kode.
            ->where('name', '!=', 'farmasi')
            ->orderBy('name')->get();
        $permissions = Permission::query()->orderBy('name')->get();

        $groups = $permissions->groupBy(fn (Permission $permission) => explode('.', $permission->name)[0]);
        $labels = [
            'dashboard' => 'Dashboard', 'patients' => 'Pasien', 'registrations' => 'Pendaftaran',
            'queues' => 'Antrean', 'schedules' => 'Jadwal Dokter', 'medical-records' => 'Rekam Medis',
            'vitals' => 'Tanda Vital', 'procedures' => 'Tindakan', 'prescriptions' => 'Resep',
            'supporting' => 'Penunjang', 'invoices' => 'Kasir', 'reports' => 'Laporan',
            'settings' => 'Pengaturan', 'users' => 'Pengguna', 'roles' => 'Hak Akses',
            'integrations' => 'Integrasi', 'audit' => 'Audit',
        ];

        return view('users.roles', compact('roles', 'groups', 'labels'));
    }

    public function update(Request $request, Role $role)
    {
        abort_unless($request->user()->can('roles.manage'), 403);

        $data = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        if ($role->name === 'admin') {
            if (! $request->user()->hasRole('admin')) {
                abort(403, 'Hanya administrator yang dapat mengubah hak akses peran administrator.');
            }

            $role->syncPermissions(Permission::all());

            return back()->with('warning', 'Peran Administrator selalu memiliki seluruh izin dan tidak dapat dikurangi.');
        }

        $requestedPermissions = $data['permissions'] ?? [];

        if (! $request->user()->hasRole('admin')) {
            $heldPermissions = $request->user()->getAllPermissions()->pluck('name')->all();
            $disallowed = array_diff($requestedPermissions, $heldPermissions);
            if ($disallowed !== []) {
                abort(403, 'Anda tidak dapat memberikan izin yang tidak Anda miliki.');
            }
        }

        if ($request->user()->hasRole($role->name) && ! in_array('roles.manage', $requestedPermissions, true)) {
            return back()->with('error', 'Anda tidak dapat mencabut izin hak akses dari peran Anda sendiri.');
        }

        $role->syncPermissions($requestedPermissions);

        activity('hak-akses')
            ->causedBy($request->user())
            ->withProperties(['role' => $role->name, 'count' => count($data['permissions'] ?? [])])
            ->log('Memperbarui izin peran');

        return back()->with('success', "Hak akses peran {$role->name} berhasil diperbarui.");
    }
}