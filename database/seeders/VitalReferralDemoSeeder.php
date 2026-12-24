<?php

namespace Database\Seeders;

use App\Models\BirthRecord;
use App\Models\DeathRecord;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\ReferralPerson;
use App\Models\ReferralRecord;
use App\Support\BranchContext;
use App\Support\SequenceGenerator;
use Illuminate\Database\Seeder;

class VitalReferralDemoSeeder extends Seeder
{
    public function run(): void
    {
        $patient = Patient::query()->first();
        $sequences = app(SequenceGenerator::class);

        if ($patient && BirthRecord::query()->count() === 0) {
            BirthRecord::create([
                'branch_id' => app(BranchContext::class)->id(),
                'certificate_no' => $sequences->next('BIRTH'),
                'child_name' => 'Demo Baby',
                'gender' => 'female',
                'birth_at' => now()->subDay(),
                'place' => 'Hospital',
                'mother_patient_id' => $patient->id,
                'father_name' => 'Demo Father',
                'note' => 'Seeded birth record',
            ]);
        }

        $deceased = Patient::query()->where('is_dead', false)->where('is_active', true)->orderBy('id')->skip(1)->first();
        if ($deceased && DeathRecord::query()->count() === 0) {
            DeathRecord::create([
                'branch_id' => app(BranchContext::class)->id(),
                'certificate_no' => $sequences->next('DEATH'),
                'patient_id' => $deceased->id,
                'death_at' => now()->subDay(),
                'place' => 'Hospital',
                'cause' => 'Seeded demo',
                'note' => 'Seeded death record',
            ]);
            $deceased->update(['is_dead' => true, 'is_active' => false]);
        }

        $person = ReferralPerson::firstOrCreate(['name' => 'Demo Referral Person'], ['commission_percent' => 10, 'phone' => '01700000002', 'is_active' => true]);
        $invoice = Invoice::query()->where('paid_amount', '>', 0)->first();
        if ($invoice && ReferralRecord::query()->where('invoice_id', $invoice->id)->count() === 0) {
            ReferralRecord::create([
                'referral_person_id' => $person->id,
                'patient_id' => $invoice->patient_id,
                'invoice_id' => $invoice->id,
                'invoice_amount' => $invoice->net_amount,
                'commission_percent' => $person->commission_percent,
                'commission_amount' => bcmul((string) $invoice->net_amount, bcdiv((string) $person->commission_percent, '100', 4), 2),
                'status' => 'unpaid',
            ]);
        }
    }
}
