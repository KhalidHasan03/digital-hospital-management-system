<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $guard = 'staff';
        $modules = [
            'dashboard', 'patients', 'appointments', 'opd', 'ipd', 'beds', 'pharmacy',
            'pathology', 'radiology', 'blood-bank', 'billing', 'front-office', 'hr',
            'finance', 'ambulance', 'vital', 'referral', 'reports', 'settings', 'staff', 'roles',
        ];
        $actions = ['view', 'add', 'edit', 'delete'];

        $permissions = [];
        foreach ($modules as $module) {
            foreach ($actions as $action) {
                $permissions[] = Permission::findOrCreate("{$module}.{$action}", $guard);
            }
        }

        $all = Permission::where('guard_name', $guard)->get();

        $rolePermissions = [
            'Super Admin' => $all,
            'Admin' => $all,
            'Doctor' => Permission::where('guard_name', $guard)->whereIn('name', [
                'dashboard.view', 'patients.view', 'appointments.view', 'appointments.edit', 'opd.view', 'opd.add', 'opd.edit', 'ipd.view', 'pathology.view', 'radiology.view', 'pharmacy.view',
            ])->get(),
            'Nurse' => Permission::where('guard_name', $guard)->whereIn('name', [
                'dashboard.view', 'patients.view', 'ipd.view', 'ipd.edit', 'beds.view', 'opd.view',
            ])->get(),
            'Pharmacist' => Permission::where('guard_name', $guard)->whereIn('name', [
                'dashboard.view', 'pharmacy.view', 'pharmacy.add', 'pharmacy.edit', 'billing.view',
            ])->get(),
            'Pathologist' => Permission::where('guard_name', $guard)->whereIn('name', [
                'dashboard.view', 'pathology.view', 'pathology.add', 'pathology.edit', 'patients.view',
            ])->get(),
            'Radiologist' => Permission::where('guard_name', $guard)->whereIn('name', [
                'dashboard.view', 'radiology.view', 'radiology.add', 'radiology.edit', 'patients.view',
            ])->get(),
            'Accountant' => Permission::where('guard_name', $guard)->whereIn('name', [
                'dashboard.view', 'billing.view', 'billing.add', 'billing.edit', 'finance.view', 'finance.add', 'finance.edit', 'reports.view',
            ])->get(),
            'Receptionist' => Permission::where('guard_name', $guard)->whereIn('name', [
                'dashboard.view', 'patients.view', 'patients.add', 'patients.edit', 'appointments.view', 'appointments.add', 'appointments.edit', 'front-office.view', 'front-office.add', 'front-office.edit', 'billing.view',
            ])->get(),
        ];

        foreach ($rolePermissions as $roleName => $perms) {
            $role = Role::findOrCreate($roleName, $guard);
            $role->syncPermissions($perms);
        }
    }
}
