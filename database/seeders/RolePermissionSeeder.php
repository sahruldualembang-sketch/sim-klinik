<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'dashboard.view',
            'patients.view', 'patients.create', 'patients.update', 'patients.delete',
            'registrations.view', 'registrations.create',
            'queues.view', 'queues.manage',
            'schedules.view', 'schedules.manage',
            'medical-records.view', 'medical-records.create', 'medical-records.update',
            'vitals.view', 'vitals.create',
            'procedures.view', 'procedures.create', 'procedures.delete',
            'prescriptions.view', 'prescriptions.create', 'prescriptions.dispense',
            'supporting.view', 'supporting.create', 'supporting.verify',
            'invoices.view', 'invoices.create', 'invoices.pay',
            'reports.view', 'reports.export',
            'settings.view', 'settings.manage',
            'users.view', 'users.manage', 'roles.manage',
            'integrations.view', 'integrations.manage',
            'audit.view',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $roles = [
            'admin' => $permissions,
            'pendaftaran' => [
                'dashboard.view', 'patients.view', 'patients.create', 'patients.update',
                'registrations.view', 'registrations.create', 'queues.view', 'queues.manage',
                'schedules.view',
            ],
            'perawat' => [
                'dashboard.view', 'patients.view', 'queues.view', 'queues.manage',
                'medical-records.view', 'vitals.view', 'vitals.create',
                'procedures.view', 'procedures.create', 'procedures.delete', 'schedules.view',
            ],
            'dokter' => [
                'dashboard.view', 'patients.view', 'queues.view',
                'medical-records.view', 'medical-records.create', 'medical-records.update',
                'vitals.view', 'procedures.view', 'procedures.create',
                'prescriptions.view', 'prescriptions.create',
                'supporting.view', 'supporting.create', 'schedules.view',
            ],
            'kasir' => [
                'dashboard.view', 'patients.view', 'invoices.view', 'invoices.create',
                'invoices.pay',
            ],
            'keuangan' => [
                'dashboard.view', 'patients.view', 'invoices.view',
                'reports.view', 'reports.export',
            ],
            'laboratorium' => [
                'dashboard.view', 'patients.view', 'supporting.view', 'supporting.create', 'supporting.verify',
            ],
            'farmasi' => [
                'dashboard.view', 'patients.view', 'prescriptions.view', 'prescriptions.dispense',
            ],
            'pemilik' => [
                'dashboard.view', 'patients.view', 'schedules.view',
                'reports.view', 'reports.export', 'audit.view',
            ],
        ];

        foreach ($roles as $roleName => $rolePermissions) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($rolePermissions);
        }
    }
}