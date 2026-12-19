<?php

namespace App\Modules\Case\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Case\Services\CaseService;
use App\Support\BranchContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CaseLookupController extends Controller
{
    public function __construct(
        private readonly CaseService $cases,
        private readonly BranchContext $branchContext,
    ) {}

    public function openCases(Request $request): JsonResponse
    {
        $patientId = (int) $request->integer('patient_id');
        if (! $patientId) {
            return response()->json([]);
        }

        if (! $this->branchContext->hasContext() && $this->branchContext->hasAnyActiveBranches()) {
            return response()->json(['message' => 'Active branch context is required.'], 422);
        }

        return response()->json(
            $this->cases->openCasesForPatient($patientId)->map(fn ($c) => [
                'id' => $c->id,
                'case_no' => $c->case_no,
                'type' => $c->type,
                'opened_at' => optional($c->opened_at)->toDateString(),
            ])->values()
        );
    }
}
