<?php

namespace Tests\Feature\Branch;

use App\Models\Branch;
use App\Models\Patient;
use App\Models\PatientBranchAccess;
use App\Models\PatientRecordAccessLog;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PatientBranchAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_create_assigns_origin_branch_and_grants_access(): void
    {
        [$branchA] = $this->setupBranches();
        $user = $this->makeUser($branchA, ['patients.view', 'patients.add']);

        $this->actingAs($user, 'staff')->post(route('patients.store'), [
            'name' => 'Branch A Patient',
            'phone' => '01710000001',
            'dob' => '1990-01-01',
        ])->assertRedirect();

        $patient = Patient::query()->where('name', 'Branch A Patient')->firstOrFail();
        $this->assertSame($branchA->id, $patient->branch_id);
        $this->assertDatabaseHas('patient_branch_accesses', [
            'patient_id' => $patient->id,
            'branch_id' => $branchA->id,
        ]);
        $this->assertNotNull($patient->patient_no);
    }

    public function test_patient_index_and_show_are_limited_to_active_branch_access(): void
    {
        [$branchA, $branchB] = $this->setupBranches();
        $user = $this->makeUser($branchA, ['patients.view']);

        $patientA = Patient::factory()->create(['branch_id' => $branchA->id, 'name' => 'Alpha Patient']);
        $patientB = Patient::factory()->create(['branch_id' => $branchB->id, 'name' => 'Beta Patient']);
        PatientBranchAccess::create(['patient_id' => $patientA->id, 'branch_id' => $branchA->id, 'access_type' => 'granted', 'granted_at' => now()]);
        PatientBranchAccess::create(['patient_id' => $patientB->id, 'branch_id' => $branchB->id, 'access_type' => 'granted', 'granted_at' => now()]);

        $this->actingAs($user, 'staff')->get(route('patients.index'))
            ->assertOk()
            ->assertSee('Alpha Patient')
            ->assertDontSee('Beta Patient');

        $this->actingAs($user, 'staff')->get(route('patients.show', $patientB))->assertForbidden();
    }

    public function test_explicit_branch_access_allows_other_branch_and_is_audited(): void
    {
        [$branchA, $branchB] = $this->setupBranches();
        $userA = $this->makeUser($branchA, ['patients.view', 'patients.edit']);
        $userB = $this->makeUser($branchB, ['patients.view']);

        $patient = Patient::factory()->create(['branch_id' => $branchA->id, 'name' => 'Shared Patient']);
        PatientBranchAccess::create(['patient_id' => $patient->id, 'branch_id' => $branchA->id, 'access_type' => 'granted', 'granted_at' => now()]);

        $this->actingAs($userA, 'staff')->post(route('patients.branch-access.grant', $patient), [
            'branch_id' => $branchB->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('patient_branch_accesses', [
            'patient_id' => $patient->id,
            'branch_id' => $branchB->id,
        ]);

        $this->actingAs($userB, 'staff')->get(route('patients.show', $patient))
            ->assertOk()
            ->assertSee('Shared Patient');

        $this->assertDatabaseHas('patient_record_access_logs', [
            'patient_id' => $patient->id,
            'action' => 'branch_access_granted',
        ]);

        $viewLog = PatientRecordAccessLog::query()->where('patient_id', $patient->id)->where('action', 'viewed')->latest('id')->first();
        $this->assertNotNull($viewLog);
        $this->assertSame($branchB->id, $viewLog->branch_id);
    }

    public function test_branch_scope_does_not_hide_patient_master_record_direct_lookup(): void
    {
        [$branchA, $branchB] = $this->setupBranches();
        $user = $this->makeUser($branchA, ['patients.view']);
        $patient = Patient::factory()->create(['branch_id' => $branchB->id, 'name' => 'Master Patient']);
        PatientBranchAccess::create(['patient_id' => $patient->id, 'branch_id' => $branchB->id, 'access_type' => 'granted', 'granted_at' => now()]);

        $this->actingAs($user, 'staff');
        app(BranchContext::class)->setActiveBranchId($branchA->id);

        $this->assertNotNull(Patient::query()->find($patient->id));
    }

    private function setupBranches(): array
    {
        $branchA = Branch::create(['name' => 'Main', 'code' => 'MAIN', 'is_active' => true]);
        $branchB = Branch::create(['name' => 'Branch B', 'code' => 'BRB', 'is_active' => true]);

        return [$branchA, $branchB];
    }

    private function makeUser(Branch $branch, array $permissions): User
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'staff');
        }

        $user = User::factory()->create();
        $user->givePermissionTo($permissions);
        $user->branches()->attach($branch->id, ['is_default' => true]);

        return $user;
    }
}
