<?php

namespace Database\Seeders;

use App\Models\Staff;
use App\Models\User;
use App\Support\SequenceGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::query()->firstOrCreate(
            ['email' => 'admin@hms.test'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        $user->syncRoles(['Super Admin']);

        Staff::query()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'employee_no' => app(SequenceGenerator::class)->next('EMP'),
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => true,
                'joined_on' => now()->toDateString(),
            ]
        );
    }
}
