<?php

namespace App\Modules\FrontOffice\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\PhoneCallLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PhoneCallLogController extends Controller
{
    public function index(): View
    {
        $logs = PhoneCallLog::query()->latest('call_date')->latest()->paginate(25);

        return view('front-office.phone-calls', compact('logs'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'call_date' => ['required', 'date'],
            'call_type' => ['required', 'in:incoming,outgoing'],
            'duration' => ['nullable', 'string', 'max:50'],
            'subject' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string'],
        ]);
        $data['created_by'] = $request->user()->id;
        PhoneCallLog::create($data);

        return back()->with('status', 'Call log saved.');
    }
}
