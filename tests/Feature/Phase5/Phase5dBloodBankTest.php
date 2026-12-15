<?php

namespace Tests\Feature\Phase5;

use App\Models\BloodBag;
use App\Models\BloodComponent;
use App\Models\BloodDonation;
use App\Models\BloodDonor;
use App\Models\BloodGroup;
use App\Models\Patient;
use App\Models\User;
use App\Modules\BloodBank\Services\BloodBankService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Phase5dBloodBankTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $user->assignRole(Role::findByName('Admin', 'staff'));

        return $user;
    }

    public function test_blood_issue_creates_invoice_and_marks_bag_issued(): void
    {
        $admin = $this->admin();
        $group = BloodGroup::create(['name' => 'A+', 'is_active' => true]);
        $component = BloodComponent::create(['name' => 'Whole Blood', 'is_active' => true]);
        $donor = BloodDonor::create(['donor_no' => 'DNR-1', 'name' => 'Donor', 'blood_group_id' => $group->id, 'is_active' => true]);
        $donation = BloodDonation::create(['blood_donor_id' => $donor->id, 'blood_group_id' => $group->id, 'donated_at' => now()->toDateString(), 'bag_no' => 'BAG-1', 'quantity_ml' => 450]);
        $bag = BloodBag::create(['blood_donation_id' => $donation->id, 'bag_no' => 'BAG-1', 'blood_group_id' => $group->id, 'blood_component_id' => $component->id, 'collected_at' => now()->toDateString(), 'expiry_date' => now()->addDays(20)->toDateString(), 'status' => 'available', 'quantity_ml' => 450]);
        $patient = Patient::create(['uhid' => 'UHID-B1', 'patient_no' => 'PAT-B1', 'name' => 'Blood Patient', 'is_active' => true]);

        $issue = app(BloodBankService::class)->createIssue([
            'patient_id' => $patient->id,
            'issue_date' => now()->toDateString(),
            'default_amount' => '1500.00',
            'items' => [['blood_bag_id' => $bag->id, 'amount' => '1500.00']],
        ]);

        $this->assertNotNull($issue->invoice_id);
        $this->assertEquals('issued', $bag->fresh()->status);
        $this->assertDatabaseHas('invoices', ['id' => $issue->invoice_id, 'net_amount' => '1500.00']);
        $this->assertDatabaseHas('blood_issue_items', ['blood_issue_id' => $issue->id, 'blood_bag_id' => $bag->id]);
    }

    public function test_double_issue_same_bag_is_rejected(): void
    {
        $admin = $this->admin();
        $group = BloodGroup::create(['name' => 'B+', 'is_active' => true]);
        $component = BloodComponent::create(['name' => 'PRBC', 'is_active' => true]);
        $donor = BloodDonor::create(['donor_no' => 'DNR-2', 'name' => 'Donor 2', 'blood_group_id' => $group->id, 'is_active' => true]);
        $donation = BloodDonation::create(['blood_donor_id' => $donor->id, 'blood_group_id' => $group->id, 'donated_at' => now()->toDateString(), 'bag_no' => 'BAG-2', 'quantity_ml' => 450]);
        $bag = BloodBag::create(['blood_donation_id' => $donation->id, 'bag_no' => 'BAG-2', 'blood_group_id' => $group->id, 'blood_component_id' => $component->id, 'collected_at' => now()->toDateString(), 'expiry_date' => now()->addDays(20)->toDateString(), 'status' => 'available', 'quantity_ml' => 450]);
        $p1 = Patient::create(['uhid' => 'UHID-B2', 'patient_no' => 'PAT-B2', 'name' => 'P1', 'is_active' => true]);
        $p2 = Patient::create(['uhid' => 'UHID-B3', 'patient_no' => 'PAT-B3', 'name' => 'P2', 'is_active' => true]);

        $svc = app(BloodBankService::class);
        $svc->createIssue(['patient_id' => $p1->id, 'issue_date' => now()->toDateString(), 'default_amount' => '1000.00', 'items' => [['blood_bag_id' => $bag->id, 'amount' => '1000.00']]]);

        $this->expectException(ValidationException::class);
        $svc->createIssue(['patient_id' => $p2->id, 'issue_date' => now()->toDateString(), 'default_amount' => '1000.00', 'items' => [['blood_bag_id' => $bag->id, 'amount' => '1000.00']]]);
    }

    public function test_stock_by_group_counts_available_only(): void
    {
        $admin = $this->admin();
        $group = BloodGroup::create(['name' => 'O+', 'is_active' => true]);
        $component = BloodComponent::create(['name' => 'Whole', 'is_active' => true]);
        $donor = BloodDonor::create(['donor_no' => 'DNR-3', 'name' => 'D3', 'blood_group_id' => $group->id, 'is_active' => true]);
        $donation = BloodDonation::create(['blood_donor_id' => $donor->id, 'blood_group_id' => $group->id, 'donated_at' => now()->toDateString(), 'bag_no' => 'BAG-3', 'quantity_ml' => 450]);
        BloodBag::create(['blood_donation_id' => $donation->id, 'bag_no' => 'BAG-3', 'blood_group_id' => $group->id, 'blood_component_id' => $component->id, 'collected_at' => now()->toDateString(), 'expiry_date' => now()->addDays(20)->toDateString(), 'status' => 'available', 'quantity_ml' => 450]);
        BloodBag::create(['blood_donation_id' => $donation->id, 'bag_no' => 'BAG-4', 'blood_group_id' => $group->id, 'blood_component_id' => $component->id, 'collected_at' => now()->toDateString(), 'expiry_date' => now()->addDays(20)->toDateString(), 'status' => 'issued', 'quantity_ml' => 450]);
        BloodBag::create(['blood_donation_id' => $donation->id, 'bag_no' => 'BAG-5', 'blood_group_id' => $group->id, 'blood_component_id' => $component->id, 'collected_at' => now()->subDays(40)->toDateString(), 'expiry_date' => now()->subDay()->toDateString(), 'status' => 'available', 'quantity_ml' => 450]);

        $count = BloodGroup::query()->whereKey($group->id)->withCount(['bags as available_bags_count' => fn ($q) => $q->where('status', 'available')->whereDate('expiry_date', '>=', now()->toDateString())])->first()->available_bags_count;
        $this->assertEquals(1, $count);
    }
}
