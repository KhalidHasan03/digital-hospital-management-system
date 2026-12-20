<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        /** @var BranchContext $branchContext */
        $branchContext = app(BranchContext::class);
        $user = $request->user('staff');
        $branchContext->resolveForUser($user);

        if (! $branchContext->hasContext() && $branchContext->hasAnyActiveBranches()
            && ! $branchContext->isSuperAdmin($user)
            && $user->activeBranchMemberships()->doesntExist()) {
            Auth::guard('staff')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'email' => 'No active branch membership is assigned to this account.',
            ])->onlyInput('email');
        }

        if ($branchContext->requiresSelection($user)) {
            return redirect()->route('branches.select');
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    public function destroy(Request $request): RedirectResponse
    {
        app(BranchContext::class)->clear();

        Auth::guard('staff')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
