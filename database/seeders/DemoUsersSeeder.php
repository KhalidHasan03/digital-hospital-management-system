<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Staff;
use App\Models\User;
use App\Support\SequenceGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUsersSeeder extends Seeder
{
    public function run(): void
    {
        $branch = Branch::query()->where('code', 'MAIN')->first();
        $defaults = [
            'Admin' => 'admin2@hms.test',
            'Doctor' => 'doctor@hms.test',
            'Nurse' => 'nurse@hms.test',
            'Pharmacist' => 'pharmacist@hms.test',
            'Pathologist' => 'pathologist@hms.test',
            'Radiologist' => 'radiologist@hms.test',
            'Accountant' => 'accountant@hms.test',
            'Receptionist' => 'receptionist@hms.test',
        ];

        foreach ($defaults as $role => $email) {
            $name = $role.' User';
            $user = User::query()->firstOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => Hash::make('password'), 'email_verified_at' => now()]
            );
            if ($branch) {
                $user->branches()->syncWithoutDetaching([
                    $branch->id => ['is_active' => true, 'is_default' => true],
                ]);
            }
            $user->syncRoles([$role]);

            $staff = Staff::query()->firstOrCreate(
                ['user_id' => $user->id],
                [
                    'employee_no' => app(SequenceGenerator::class)->next('EMP'),
                    'branch_id' => $branch?->id,
                    'name' => $name,
                    'email' => $email,
                    'is_active' => true,
                    'is_doctor' => $role === 'Doctor',
                    'joined_on' => now()->toDateString(),
                ]
            );
            if ($branch && (int) $staff->branch_id !== (int) $branch->id) {
                $staff->update(['branch_id' => $branch->id]);
            }
        }
    }
}
