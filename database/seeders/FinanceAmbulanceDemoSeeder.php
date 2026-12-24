<?php

namespace Database\Seeders;

use App\Models\Ambulance;
use App\Models\AmbulanceCall;
use App\Models\Expense;
use App\Models\ExpenseHead;
use App\Models\Income;
use App\Models\IncomeHead;
use App\Models\Patient;
use App\Modules\Ambulance\Services\AmbulanceService;
use App\Support\BranchContext;
use Illuminate\Database\Seeder;

class FinanceAmbulanceDemoSeeder extends Seeder
{
    public function run(): void
    {
        $ih = IncomeHead::firstOrCreate(['name' => 'Consultation Income'], ['is_active' => true]);
        $eh = ExpenseHead::firstOrCreate(['name' => 'Utilities'], ['is_active' => true]);

        Income::firstOrCreate(['name' => 'Demo Income', 'date' => now()->toDateString()], [
            'branch_id' => app(BranchContext::class)->id(),
            'income_head_id' => $ih->id,
            'invoice_no' => 'INC-0001',
            'amount' => 5000,
            'note' => 'Seeded income',
        ]);

        Expense::firstOrCreate(['name' => 'Demo Expense', 'date' => now()->toDateString()], [
            'branch_id' => app(BranchContext::class)->id(),
            'expense_head_id' => $eh->id,
            'invoice_no' => 'EXP-0001',
            'amount' => 1200,
            'note' => 'Seeded expense',
        ]);

        $ambulance = Ambulance::withoutBranchScope()->firstOrCreate(['vehicle_number' => 'AMB-001'], [
            'branch_id' => app(BranchContext::class)->id(),
            'model' => 'Demo Van',
            'driver_name' => 'Demo Driver',
            'driver_contact' => '01700000001',
            'status' => 'available',
            'is_active' => true,
        ]);
        if ($ambulance->branch_id === null) {
            $ambulance->update(['branch_id' => app(BranchContext::class)->id()]);
        }

        if (AmbulanceCall::query()->count() === 0) {
            $patient = Patient::query()->first();
            if ($patient) {
                app(AmbulanceService::class)->createCall([
                    'ambulance_id' => $ambulance->id,
                    'patient_id' => $patient->id,
                    'pickup_point' => 'Demo Pickup',
                    'destination' => 'Hospital',
                    'charge' => 1500,
                ]);
            }
        }
    }
}
