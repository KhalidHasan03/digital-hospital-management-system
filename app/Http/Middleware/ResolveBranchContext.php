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

        return $next($request);
    }
}
