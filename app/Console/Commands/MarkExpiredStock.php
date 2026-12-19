<?php

namespace App\Console\Commands;

use App\Models\BloodBag;
use App\Models\MedicineBatch;
use Illuminate\Console\Command;

class MarkExpiredStock extends Command
{
    protected $signature = 'hospital:mark-expired-stock {--date= : Date to evaluate (Y-m-d), defaults to today}';

    protected $description = 'Mark expired blood bags and medicine batches';

    public function handle(): int
    {
        $date = $this->option('date') ?: now()->toDateString();

        $bags = BloodBag::query()
            ->where('status', 'available')
            ->whereDate('expiry_date', '<', $date)
            ->update(['status' => 'expired']);

        $batches = MedicineBatch::query()
            ->where('is_active', true)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<', $date)
            ->update(['is_active' => false]);

        $this->info("Expired blood bags marked: {$bags}");
        $this->info("Expired medicine batches marked: {$batches}");

        return self::SUCCESS;
    }
}
