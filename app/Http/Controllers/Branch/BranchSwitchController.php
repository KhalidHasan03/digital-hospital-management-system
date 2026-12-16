<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Models\BranchSwitchLog;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BranchSwitchController extends Controller
{
    public function select(Request $request, BranchContext $branchContext): View|RedirectResponse
    {
        $user = $request->user('staff');
        $branches = $branchContext->allowedBranches($user);
        $current = $branchContext->current();

        if ($current && $branches->contains('id', $current->id) && $branches->count() === 1 && ! $branchContext->isSuperAdmin($user)) {
            return redirect()->intended(route('dashboard'));
        }

        return view('branches.select', [
            'branches' => $branches,
            'currentBranch' => $current,
            'requiresSelection' => $branchContext->requiresSelection($user),
        ]);
    }

    public function switch(Request $request, BranchContext $branchContext): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer'],
        ]);

        $user = $request->user('staff');
        $branchId = (int) $validated['branch_id'];

        if (! $branchContext->canAccess($user, $branchId)) {
            return back()->withErrors(['branch_id' => 'You are not authorized to access the selected branch.']);
        }

        $fromBranchId = $branchContext->id();
        if ($fromBranchId !== $branchId) {
            $branchContext->setActiveBranchId($branchId);
            session()->put(BranchContext::SESSION_KEY, $branchId);
            $request->session()->regenerate();

            BranchSwitchLog::query()->create([
                'user_id' => $user->id,
                'from_branch_id' => $fromBranchId,
                'to_branch_id' => $branchId,
                'action' => $fromBranchId ? 'switch' : 'select',
                'ip_address' => $request->ip(),
                'user_agent' => (string) $request->userAgent(),
                'meta' => [
                    'role_super_admin' => $branchContext->isSuperAdmin($user),
                ],
            ]);
        }

        return redirect()->intended(route('dashboard'))->with('status', 'Active branch updated.');
    }
}
