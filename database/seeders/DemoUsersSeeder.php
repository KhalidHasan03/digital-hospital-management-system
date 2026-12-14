<?php

namespace Database\Seeders;

use App\Models\Staff;
use App\Models\User;
use App\Support\SequenceGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUsersSeeder extends Seeder
{
    public function run(): void
    {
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
            $user->syncRoles([$role]);

            Staff::query()->firstOrCreate(
                ['user_id' => $user->id],
                [
                    'employee_no' => app(SequenceGenerator::class)->next('EMP'),
                    'name' => $name,
                    'email' => $email,
                    'is_active' => true,
                    'is_doctor' => $role === 'Doctor',
                    'joined_on' => now()->toDateString(),
                ]
            );
        }
    }
}
