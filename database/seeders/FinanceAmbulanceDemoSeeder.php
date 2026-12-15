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
use Illuminate\Database\Seeder;

class FinanceAmbulanceDemoSeeder extends Seeder
{
    public function run(): void
    {
        $ih = IncomeHead::firstOrCreate(['name' => 'Consultation Income'], ['is_active' => true]);
        $eh = ExpenseHead::firstOrCreate(['name' => 'Utilities'], ['is_active' => true]);

        Income::firstOrCreate(['name' => 'Demo Income', 'date' => now()->toDateString()], [
            'income_head_id' => $ih->id,
            'invoice_no' => 'INC-0001',
            'amount' => 5000,
            'note' => 'Seeded income',
        ]);

        Expense::firstOrCreate(['name' => 'Demo Expense', 'date' => now()->toDateString()], [
            'expense_head_id' => $eh->id,
            'invoice_no' => 'EXP-0001',
            'amount' => 1200,
            'note' => 'Seeded expense',
        ]);

        $ambulance = Ambulance::firstOrCreate(['vehicle_number' => 'AMB-001'], [
            'model' => 'Demo Van',
            'driver_name' => 'Demo Driver',
            'driver_contact' => '01700000001',
            'status' => 'available',
            'is_active' => true,
        ]);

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
