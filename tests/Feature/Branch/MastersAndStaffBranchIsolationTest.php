<?php

namespace Tests\Feature\Branch;

use App\Models\Branch;
use App\Models\Staff;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class MastersAndStaffBranchIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_branch_owned_master_requires_active_branch_context(): void
    {
        [$branchA] = $this->branches();
        $user = $this->userWith('settings.edit', $branchA);
        $user->branches()->detach();

        $this->actingAs($user, 'staff')
            ->post(route('masters.floors.store'), ['name' => 'Floor X', 'is_active' => 1])
            ->assertRedirect(route('branches.select'));

        $this->assertDatabaseCount('floors', 0);
    }

    public function test_staff_index_and_show_are_scoped_to_active_branch(): void
    {
        [$branchA, $branchB] = $this->branches();
        $user = $this->userWith('staff.view', $branchA);
        $userA = User::factory()->create(['name' => 'Branch A Staff', 'email' => 'a@example.test']);
        $userB = User::factory()->create(['name' => 'Branch B Staff', 'email' => 'b@example.test']);
        $staffA = Staff::query()->create(['user_id' => $userA->id, 'branch_id' => $branchA->id, 'name' => 'Branch A Staff', 'email' => 'a@example.test', 'employee_no' => 'EMP-A']);
        $staffB = Staff::query()->create(['user_id' => $userB->id, 'branch_id' => $branchB->id, 'name' => 'Branch B Staff', 'email' => 'b@example.test', 'employee_no' => 'EMP-B']);

        $this->actingAs($user, 'staff')
            ->get(route('staff.index'))
            ->assertOk()
            ->assertSee('Branch A Staff')
            ->assertDontSee('Branch B Staff');

        $this->actingAs($user, 'staff')->get(route('staff.show', $staffA))->assertOk();
        $this->actingAs($user, 'staff')->get(route('staff.show', $staffB))->assertNotFound();
    }

    private function branches(): array
    {
        return [
            Branch::query()->create(['name' => 'Main', 'code' => 'MAIN', 'is_active' => true]),
            Branch::query()->create(['name' => 'Coast', 'code' => 'COAST', 'is_active' => true]),
        ];
    }

    private function userWith(string $permission, Branch $branch): User
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $perm = Permission::findOrCreate($permission, 'staff');
        $role = Role::findOrCreate('Admin', 'staff');
        $role->givePermissionTo($perm);

        $user = User::factory()->create();
        $user->assignRole($role);
        $user->branches()->sync([$branch->id => ['is_active' => true, 'is_default' => true]]);
        $this->setActiveBranch($branch->id);

        return $user;
    }

    private function setActiveBranch(int $branchId): void
    {
        $this->withSession([BranchContext::SESSION_KEY => $branchId]);
    }
}
