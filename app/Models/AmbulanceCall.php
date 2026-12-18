<?php

namespace App\Models;

use App\Models\Concerns\HasBranchScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AmbulanceCall extends Model
{
    use HasBranchScope;
    use HasFactory;

    protected $fillable = ['branch_id', 'case_reference', 'ambulance_id', 'patient_id', 'patient_name', 'contact', 'pickup_point', 'destination', 'call_at', 'charge', 'status', 'bill_id', 'invoice_id', 'created_by'];

    protected function casts(): array
    {
        return ['call_at' => 'datetime', 'charge' => 'decimal:2'];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function ambulance(): BelongsTo
    {
        return $this->belongsTo(Ambulance::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
