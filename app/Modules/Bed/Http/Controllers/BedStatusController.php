<?php

namespace App\Modules\Bed\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Bed;
use App\Models\BedAllotment;
use App\Modules\Dashboard\Services\DashboardService;
use Illuminate\View\View;

class BedStatusController extends Controller
{
    public function __construct(private readonly DashboardService $dashboard) {}

    public function index(): View
    {
        $this->authorize('viewAny', Bed::class);

        $beds = Bed::query()->with(['bedGroup.floor', 'bedType'])->orderBy('name')->get();
        $allotments = BedAllotment::query()
            ->where('is_active', true)
            ->with(['patient', 'admission'])
            ->get()
            ->keyBy('bed_id');
        $occupancy = $this->dashboard->occupancy();

        return view('beds.status', compact('beds', 'allotments', 'occupancy'));
    }
}
