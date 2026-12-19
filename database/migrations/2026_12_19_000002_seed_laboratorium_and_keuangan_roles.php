<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $roles = [
            'kasir' => [
                'dashboard.view', 'patients.view', 'invoices.view', 'invoices.create',
                'invoices.pay',
            ],
            'keuangan' => [
                'dashboard.view', 'patients.view', 'invoices.view',
                'reports.view', 'reports.export',
            ],
            'laboratorium' => [
                'dashboard.view', 'patients.view', 'supporting.view', 'supporting.verify',
            ],
        ];

        foreach ($roles as $roleName => $permissions) {
            foreach ($permissions as $permission) {
                Permission::findOrCreate($permission, 'web');
            }
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($permissions);
        }
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::query()->whereIn('name', ['keuangan', 'laboratorium'])->delete();
    }
};
