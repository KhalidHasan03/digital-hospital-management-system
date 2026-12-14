<?php

namespace App\Modules\Staff\Services;

use App\Models\Staff;
use App\Models\User;
use App\Support\SequenceGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class StaffService
{
    public function __construct(private readonly SequenceGenerator $sequences) {}

    public function create(array $data): Staff
    {
        return DB::transaction(function () use ($data) {
            $roleNames = $data['roles'] ?? [];
            unset($data['roles']);

            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password'] ?? 'password'),
            ]);

            $data['user_id'] = $user->id;
            $data['employee_no'] = $data['employee_no'] ?? $this->sequences->next('EMP');
            $data['is_active'] = $data['is_active'] ?? true;
            $data['is_doctor'] = $data['is_doctor'] ?? false;
            $staff = Staff::create($data);

            if ($roleNames) {
                $roles = Role::query()->whereIn('name', $roleNames)->where('guard_name', 'staff')->get();
                $user->syncRoles($roles);
            }

            return $staff->fresh(['user.roles', 'department', 'designation', 'specialization']);
        });
    }

    public function update(Staff $staff, array $data): Staff
    {
        return DB::transaction(function () use ($staff, $data) {
            $roleNames = $data['roles'] ?? null;
            unset($data['roles']);
            $password = $data['password'] ?? null;
            unset($data['password']);

            $staff->update($data);
            $userData = ['name' => $staff->name, 'email' => $staff->email];
            if ($password) {
                $userData['password'] = Hash::make($password);
            }
            $staff->user?->update($userData);

            if (is_array($roleNames)) {
                $roles = Role::query()->whereIn('name', $roleNames)->where('guard_name', 'staff')->get();
                $staff->user?->syncRoles($roles);
            }

            return $staff->fresh(['user.roles', 'department', 'designation', 'specialization']);
        });
    }
}
