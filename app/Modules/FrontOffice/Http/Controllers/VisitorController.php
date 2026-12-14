<?php

namespace App\Modules\FrontOffice\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Models\Visitor;
use App\Modules\FrontOffice\Http\Requests\StoreVisitorRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class VisitorController extends Controller
{
    public function index(): View
    {
        $visitors = Visitor::query()->with('patient')->latest('visited_at')->paginate(20);

        return view('front-office.visitors.index', compact('visitors'));
    }

    public function create(): View
    {
        $patients = Patient::query()->orderBy('name')->limit(200)->get();

        return view('front-office.visitors.create', compact('patients'));
    }

    public function store(StoreVisitorRequest $request): RedirectResponse
    {
        Visitor::create($request->validated() + ['created_by' => Auth::id()]);

        return redirect()->route('front-office.visitors.index')->with('status', 'Visitor logged.');
    }

    public function markOut(Visitor $visitor): RedirectResponse
    {
        $visitor->update(['out_at' => now()]);

        return back()->with('status', 'Visitor marked out.');
    }
}
