<?php

namespace App\Modules\Staff\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Specialization;
use App\Models\Staff;
use App\Modules\Staff\Http\Requests\StoreStaffRequest;
use App\Modules\Staff\Http\Requests\UpdateStaffRequest;
use App\Modules\Staff\Services\StaffService;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class StaffController extends Controller
{
    public function __construct(
        private readonly StaffService $service,
        private readonly BranchContext $branchContext,
    ) {}

    public function index(): View
    {
        $this->ensureBranchContext();

        $staff = $this->scopedQuery()
            ->with(['user.roles', 'department', 'designation', 'specialization'])
            ->latest()
            ->paginate(15);

        return view('staff.index', compact('staff'));
    }

    public function create(): View
    {
        $this->ensureBranchContext();

        return view('staff.create', $this->formData());
    }

    public function store(StoreStaffRequest $request): RedirectResponse
    {
        $this->ensureBranchContext();
        $staff = $this->service->create($request->validated());

        return redirect()->route('staff.show', $staff)->with('status', 'Staff created.');
    }

    public function show(Request $request, string $staff): View
    {
        $this->ensureBranchContext();
        $staff = $this->scopedQuery()
            ->with(['user.roles', 'user.activeBranchMemberships', 'department', 'designation', 'specialization'])
            ->findOrFail($staff);

        return view('staff.show', compact('staff'));
    }

    public function edit(Request $request, string $staff): View
    {
        $this->ensureBranchContext();
        $staff = $this->scopedQuery()->with(['user.roles', 'user.activeBranchMemberships'])->findOrFail($staff);

        return view('staff.edit', array_merge($this->formData($staff), compact('staff')));
    }

    public function update(UpdateStaffRequest $request, string $staff): RedirectResponse
    {
        $this->ensureBranchContext();
        $staff = $this->scopedQuery()->findOrFail($staff);
        $this->service->update($staff, $request->validated());

        return redirect()->route('staff.show', $staff)->with('status', 'Staff updated.');
    }

    public function destroy(Request $request, string $staff): RedirectResponse
    {
        $this->ensureBranchContext();
        $staff = $this->scopedQuery()->findOrFail($staff);
        $staff->user?->delete();
        $staff->delete();

        return redirect()->route('staff.index')->with('status', 'Staff deleted.');
    }

    private function formData(?Staff $staff = null): array
    {
        $user = request()->user('staff');

        return [
            'departments' => Department::orderBy('name')->get(),
            'designations' => Designation::orderBy('name')->get(),
            'specializations' => Specialization::orderBy('name')->get(),
            'roles' => Role::query()->where('guard_name', 'staff')->orderBy('name')->get(),
            'branches' => $this->branchContext->allowedBranches($user),
            'selectedBranchIds' => $staff?->user?->activeBranchMemberships()->pluck('branches.id')->map(fn ($id) => (int) $id)->all() ?? [],
        ];
    }

    private function scopedQuery()
    {
        $query = Staff::query();
        $branchId = $this->branchContext->id();

        if ($branchId) {
            $query->where(function ($q) use ($branchId) {
                $q->where('branch_id', $branchId)->orWhereNull('branch_id');
            });
        }

        return $query;
    }

    private function ensureBranchContext(): void
    {
        if (! $this->branchContext->id() && $this->branchContext->hasAnyActiveBranches()) {
            abort(403, 'Active branch context is required.');
        }
    }
}
