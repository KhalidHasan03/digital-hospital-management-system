<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Setting;
use App\Support\BranchContext;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $branch = Branch::query()->firstOrCreate(
            ['code' => 'MAIN'],
            ['name' => 'Main Branch', 'is_active' => true]
        );
        app(BranchContext::class)->setActiveBranch($branch);

        $defaults = [
            ['group' => 'general', 'key' => 'hospital_name', 'value' => 'United Hospital Limited'],
            ['group' => 'general', 'key' => 'currency', 'value' => 'BDT'],
            ['group' => 'general', 'key' => 'currency_symbol', 'value' => '৳'],
            ['group' => 'general', 'key' => 'timezone', 'value' => 'Asia/Dhaka'],
            ['group' => 'general', 'key' => 'language', 'value' => 'en'],
            ['group' => 'billing', 'key' => 'credit_limit_action', 'value' => 'warn'],
            ['group' => 'billing', 'key' => 'default_credit_limit', 'value' => '20000.00'],
        ];

        foreach ($defaults as $setting) {
            Setting::query()->updateOrCreate(
                ['branch_id' => $branch->id, 'key' => $setting['key']],
                ['group' => $setting['group'], 'value' => $setting['value']]
            );
        }
    }
}
