<?php

use App\Models\Branch;
use App\Models\BranchSwitchLog;
use App\Models\User;
use App\Support\BranchContext;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Hash;

function makeBranch(array $overrides = []): Branch
{
    return Branch::query()->create(array_merge([
        'name' => 'Main Branch',
        'code' => 'MAIN',
        'address' => 'Test Address',
        'phone' => '0000',
        'is_active' => true,
    ], $overrides));
}

function attachBranch(User $user, Branch $branch, bool $isDefault = true, bool $isActive = true): void
{
    $user->branches()->attach($branch->id, [
        'is_default' => $isDefault,
        'is_active' => $isActive,
    ]);
}

test('authorized member resolves assigned branch context', function () {
    $branch = makeBranch();
    $user = User::factory()->create();
    attachBranch($user, $branch);

    $response = $this->actingAs($user, 'staff')->get(route('dashboard'));

    $response->assertOk();
    expect(session(BranchContext::SESSION_KEY))->toBe($branch->id);
    expect(app(BranchContext::class)->id())->toBe($branch->id);
});

test('user cannot switch to branch without membership', function () {
    $own = makeBranch(['code' => 'OWN', 'name' => 'Own']);
    $other = makeBranch(['code' => 'OTH', 'name' => 'Other']);
    $user = User::factory()->create();
    attachBranch($user, $own);

    $this->actingAs($user, 'staff')->get(route('dashboard'))->assertOk();

    $response = $this->from(route('branches.select'))
        ->post(route('branches.switch'), ['branch_id' => $other->id]);

    $response->assertRedirect(route('branches.select'));
    $response->assertSessionHasErrors('branch_id');
    expect(session(BranchContext::SESSION_KEY))->toBe($own->id);
    $this->assertDatabaseMissing('branch_switch_logs', [
        'user_id' => $user->id,
        'to_branch_id' => $other->id,
    ]);
});

test('inactive membership is rejected for switching and resolution', function () {
    $branch = makeBranch();
    $user = User::factory()->create();
    attachBranch($user, $branch, isDefault: true, isActive: false);

    $response = $this->actingAs($user, 'staff')->get(route('dashboard'));

    $response->assertRedirect(route('branches.select'));
    expect(session(BranchContext::SESSION_KEY))->toBeNull();
});

test('inactive branch cannot be selected', function () {
    $active = makeBranch(['code' => 'ACT', 'name' => 'Active']);
    $inactive = makeBranch(['code' => 'INA', 'name' => 'Inactive', 'is_active' => false]);
    $user = User::factory()->create();
    attachBranch($user, $active);

    $this->actingAs($user, 'staff')->get(route('dashboard'))->assertOk();

    $response = $this->from(route('branches.select'))
        ->post(route('branches.switch'), ['branch_id' => $inactive->id]);

    $response->assertRedirect(route('branches.select'));
    $response->assertSessionHasErrors('branch_id');
    expect(session(BranchContext::SESSION_KEY))->toBe($active->id);
});

test('super admin can select any active branch', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $branchA = makeBranch(['code' => 'A', 'name' => 'Branch A']);
    $branchB = makeBranch(['code' => 'B', 'name' => 'Branch B']);
    $admin = User::factory()->create();
    $admin->assignRole('Super Admin');

    $response = $this->actingAs($admin, 'staff')->get(route('dashboard'));
    $response->assertRedirect(route('branches.select'));

    $switch = $this->post(route('branches.switch'), ['branch_id' => $branchB->id]);
    $switch->assertRedirect(route('dashboard'));
    expect(session(BranchContext::SESSION_KEY))->toBe($branchB->id);

    $this->assertDatabaseHas('branch_switch_logs', [
        'user_id' => $admin->id,
        'from_branch_id' => null,
        'to_branch_id' => $branchB->id,
        'action' => 'select',
    ]);
});

test('forged branch id cannot override trusted context', function () {
    $own = makeBranch(['code' => 'OWN', 'name' => 'Own']);
    $other = makeBranch(['code' => 'OTH', 'name' => 'Other']);
    $user = User::factory()->create();
    attachBranch($user, $own);

    $this->actingAs($user, 'staff')
        ->withSession([BranchContext::SESSION_KEY => $other->id])
        ->get(route('dashboard'))
        ->assertOk();

    expect(session(BranchContext::SESSION_KEY))->toBe($own->id);
    expect(app(BranchContext::class)->id())->toBe($own->id);
});

test('branch switching is recorded in audit logs', function () {
    $first = makeBranch(['code' => 'ONE', 'name' => 'One']);
    $second = makeBranch(['code' => 'TWO', 'name' => 'Two']);
    $user = User::factory()->create();
    attachBranch($user, $first, isDefault: true);
    attachBranch($user, $second, isDefault: false);

    $this->actingAs($user, 'staff')->get(route('dashboard'))->assertOk();
    expect(session(BranchContext::SESSION_KEY))->toBe($first->id);

    $response = $this->post(route('branches.switch'), ['branch_id' => $second->id]);
    $response->assertRedirect(route('dashboard'));

    $log = BranchSwitchLog::query()->where('user_id', $user->id)->latest('id')->first();
    expect($log)->not->toBeNull();
    expect($log->from_branch_id)->toBe($first->id);
    expect($log->to_branch_id)->toBe($second->id);
    expect($log->action)->toBe('switch');
    expect($log->ip_address)->not->toBeNull();
});

test('missing branch context is handled safely', function () {
    makeBranch();
    $user = User::factory()->create();

    $response = $this->actingAs($user, 'staff')->get(route('dashboard'));

    $response->assertRedirect(route('branches.select'));
    $this->get(route('branches.select'))->assertOk();
});

test('user with memberships but no selected context is redirected to branch selection', function () {
    $a = makeBranch(['code' => 'A', 'name' => 'A']);
    $b = makeBranch(['code' => 'B', 'name' => 'B']);
    $user = User::factory()->create();
    attachBranch($user, $a, isDefault: false);
    attachBranch($user, $b, isDefault: false);

    $response = $this->actingAs($user, 'staff')->get(route('patients.index'));

    $response->assertRedirect(route('branches.select'));
});

test('normal user without membership cannot login when active branches exist', function () {
    makeBranch();
    $user = User::factory()->create([
        'password' => Hash::make('password'),
    ]);

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertGuest('staff');
    $response->assertSessionHasErrors('email');
});

test('logout clears branch context and audit does not leak', function () {
    $branch = makeBranch();
    $user = User::factory()->create();
    attachBranch($user, $branch);

    $this->actingAs($user, 'staff')->get(route('dashboard'))->assertOk();
    expect(session(BranchContext::SESSION_KEY))->toBe($branch->id);

    $this->post(route('logout'))->assertRedirect('/');

    $this->assertGuest('staff');
    expect(session(BranchContext::SESSION_KEY))->toBeNull();
});

test('login resolves single membership and regenerates session', function () {
    $branch = makeBranch();
    $user = User::factory()->create(['password' => Hash::make('password')]);
    attachBranch($user, $branch);
    $old = session()->getId();

    $response = $this->post('/login', ['email' => $user->email, 'password' => 'password']);

    $response->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($user, 'staff');
    expect(session(BranchContext::SESSION_KEY))->toBe($branch->id);
    expect(session()->getId())->not->toBe($old);
});

test('super admin with no memberships can bootstrap by selecting active branch', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $branch = makeBranch(['code' => 'BOOT', 'name' => 'Bootstrap']);
    $admin = User::factory()->create();
    $admin->assignRole('Super Admin');

    $this->actingAs($admin, 'staff')->get(route('dashboard'))->assertRedirect(route('branches.select'));

    $this->post(route('branches.switch'), ['branch_id' => $branch->id])->assertRedirect(route('dashboard'));
    expect(app(BranchContext::class)->id())->toBe($branch->id);
});
