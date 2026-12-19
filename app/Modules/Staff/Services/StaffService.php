<?php

namespace App\Modules\Staff\Services;

use App\Models\Staff;
use App\Models\User;
use App\Support\BranchContext;
use App\Support\SequenceGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class StaffService
{
    public function __construct(
        private readonly SequenceGenerator $sequences,
        private readonly BranchContext $branchContext,
    ) {}

    public function create(array $data): Staff
    {
        return DB::transaction(function () use ($data) {
            $roleNames = $data['roles'] ?? [];
            unset($data['roles']);
            $branchIds = $this->normalizeBranchIds($data['branch_ids'] ?? []);
            unset($data['branch_ids']);

            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password'] ?? 'password'),
            ]);

            $data['user_id'] = $user->id;
            $data['employee_no'] = $data['employee_no'] ?? $this->sequences->next('EMP');
            $data['is_active'] = $data['is_active'] ?? true;
            $data['is_doctor'] = $data['is_doctor'] ?? false;
            $data['branch_id'] = $data['branch_id'] ?? $this->branchContext->id();
            $staff = Staff::create($data);

            $this->syncBranches($user, $branchIds, $staff->branch_id ? (int) $staff->branch_id : null);

            if ($roleNames) {
                $roles = Role::query()->whereIn('name', $roleNames)->where('guard_name', 'staff')->get();
                $user->syncRoles($roles);
            }

            return $staff->fresh(['user.roles', 'department', 'designation', 'specialization', 'branch']);
        });
    }

    public function update(Staff $staff, array $data): Staff
    {
        return DB::transaction(function () use ($staff, $data) {
            $roleNames = $data['roles'] ?? null;
            unset($data['roles']);
            $password = $data['password'] ?? null;
            unset($data['password']);
            $branchIds = array_key_exists('branch_ids', $data) ? $this->normalizeBranchIds($data['branch_ids'] ?? []) : null;
            unset($data['branch_ids']);
            unset($data['branch_id']);

            $staff->update($data);
            $userData = ['name' => $staff->name, 'email' => $staff->email];
            if ($password) {
                $userData['password'] = Hash::make($password);
            }
            $staff->user?->update($userData);

            if (is_array($branchIds) && $staff->user) {
                $this->syncBranches($staff->user, $branchIds, $staff->branch_id ? (int) $staff->branch_id : null);
            }

            if (is_array($roleNames)) {
                $roles = Role::query()->whereIn('name', $roleNames)->where('guard_name', 'staff')->get();
                $staff->user?->syncRoles($roles);
            }

            return $staff->fresh(['user.roles', 'department', 'designation', 'specialization', 'branch']);
        });
    }

    private function normalizeBranchIds(array $branchIds): array
    {
        return collect($branchIds)
            ->filter(fn ($id) => $id !== null && $id !== '')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    private function syncBranches(User $user, array $branchIds, ?int $defaultBranchId): void
    {
        if ($defaultBranchId && ! in_array($defaultBranchId, $branchIds, true)) {
            $branchIds[] = $defaultBranchId;
        }

        $sync = [];
        foreach (array_values(array_unique($branchIds)) as $id) {
            $sync[$id] = [
                'is_active' => true,
                'is_default' => $defaultBranchId ? $id === $defaultBranchId : false,
            ];
        }

        $user->branches()->sync($sync);
    }
}
