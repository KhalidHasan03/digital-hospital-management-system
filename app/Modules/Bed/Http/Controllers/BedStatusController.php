<?php

namespace App\Modules\Bed\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Bed;
use App\Models\BedAllotment;
use Illuminate\View\View;

class BedStatusController extends Controller
{
    public function index(): View
    {
        $beds = Bed::query()->with(['bedGroup.floor', 'bedType'])->orderBy('name')->get();
        $allotments = BedAllotment::query()
            ->where('is_active', true)
            ->with(['patient', 'admission'])
            ->get()
            ->keyBy('bed_id');

        return view('beds.status', compact('beds', 'allotments'));
    }
}
