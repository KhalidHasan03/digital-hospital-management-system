<?php

namespace App\Modules\BloodBank\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\BloodBag;
use App\Models\BloodComponent;
use App\Models\BloodDonation;
use App\Models\BloodDonor;
use App\Models\BloodGroup;
use App\Modules\BloodBank\Http\Requests\StoreBloodDonationRequest;
use App\Modules\BloodBank\Http\Requests\StoreBloodDonorRequest;
use App\Support\BranchContext;
use App\Support\SequenceGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BloodDonorController extends Controller
{
    public function __construct(
        private readonly SequenceGenerator $sequences,
        private readonly BranchContext $branchContext,
    ) {}

    public function index(): View
    {
        abort_unless($this->branchContext->hasContext() || ! $this->branchContext->hasAnyActiveBranches(), 403);
        $donors = BloodDonor::query()->with('bloodGroup')->latest()->paginate(20);
        $groups = BloodGroup::query()->where('is_active', true)->orderBy('name')->get();
        $components = BloodComponent::query()->where('is_active', true)->orderBy('name')->get();
        $bags = BloodBag::query()->with(['bloodGroup', 'component', 'donation.donor'])->latest()->limit(50)->get();

        return view('blood-bank.donors', compact('donors', 'groups', 'components', 'bags'));
    }

    public function storeDonor(StoreBloodDonorRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $branchId = $this->branchContext->id();
        if (! $branchId && $this->branchContext->hasAnyActiveBranches()) {
            abort(403);
        }
        $data['is_active'] = $request->boolean('is_active', true);
        $data['donor_no'] = $this->sequences->next('DNR');
        $data['branch_id'] = $branchId;
        BloodDonor::create($data);

        return back()->with('status', 'Donor saved.');
    }

    public function storeDonation(StoreBloodDonationRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $branchId = $this->branchContext->id();
        if (! $branchId && $this->branchContext->hasAnyActiveBranches()) {
            abort(403);
        }
        DB::transaction(function () use ($data, $branchId) {
            $donor = BloodDonor::query()->lockForUpdate()->findOrFail($data['blood_donor_id']);
            if ($branchId && ($donor->branch_id === null || (int) $donor->branch_id !== (int) $branchId)) {
                throw ValidationException::withMessages(['blood_donor_id' => 'Selected donor does not belong to the active branch.']);
            }
            $donation = BloodDonation::create([
                'branch_id' => $branchId,
                'blood_donor_id' => $donor->id,
                'blood_group_id' => $donor->blood_group_id,
                'donated_at' => $data['donated_at'],
                'bag_no' => $data['bag_no'],
                'quantity_ml' => $data['quantity_ml'] ?? 450,
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);
            BloodBag::create([
                'branch_id' => $branchId,
                'blood_donation_id' => $donation->id,
                'bag_no' => $data['bag_no'],
                'blood_group_id' => $donor->blood_group_id,
                'blood_component_id' => $data['blood_component_id'],
                'collected_at' => $data['donated_at'],
                'expiry_date' => $data['expiry_date'],
                'status' => 'available',
                'quantity_ml' => $data['quantity_ml'] ?? 450,
                'notes' => $data['notes'] ?? null,
            ]);
            $donor->update(['last_donated_at' => $data['donated_at']]);
        });

        return back()->with('status', 'Donation/bag recorded.');
    }

    public function storeGroup(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:10', 'unique:blood_groups,name']]);
        BloodGroup::create(['name' => strtoupper($data['name']), 'is_active' => true]);

        return back()->with('status', 'Blood group saved.');
    }

    public function storeComponent(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:50', 'unique:blood_components,name']]);
        BloodComponent::create(['name' => $data['name'], 'is_active' => true]);

        return back()->with('status', 'Component saved.');
    }
}
