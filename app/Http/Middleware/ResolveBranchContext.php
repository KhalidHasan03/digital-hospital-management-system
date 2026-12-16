<?php

namespace App\Http\Middleware;

use App\Support\BranchContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveBranchContext
{
    public function __construct(private BranchContext $branchContext) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('staff');

        if (! $user) {
            $this->branchContext->clear();

            return $next($request);
        }

        $this->branchContext->resolveForUser($user);

        $route = $request->route();
        $routeName = $route?->getName();
        $isBranchRoute = is_string($routeName) && str_starts_with($routeName, 'branches.');
        $isExempt = $isBranchRoute
            || $routeName === 'logout'
            || (is_string($routeName) && str_starts_with($routeName, 'profile.'))
            || (is_string($routeName) && str_starts_with($routeName, 'password.'))
            || (is_string($routeName) && str_starts_with($routeName, 'verification.'));

        if (! $this->branchContext->hasContext() && ! $isExempt) {
            if ($this->branchContext->requiresSelection($user)) {
                return redirect()->route('branches.select');
            }

            if (! $this->branchContext->hasAnyActiveBranches()) {
                return $next($request);
            }

            if (! $this->branchContext->isSuperAdmin($user)) {
                abort(403, 'No active branch membership assigned.');
            }
        }

        return $next($request);
    }
}
