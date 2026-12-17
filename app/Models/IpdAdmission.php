<?php

namespace App\Models;

use App\Models\Concerns\HasBranchScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IpdAdmission extends Model
{
    use HasBranchScope;
    use HasFactory;

    public const STATUS_ADMITTED = 'admitted';

    public const STATUS_DISCHARGED = 'discharged';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'branch_id', 'ipd_no', 'patient_id', 'case_reference_id', 'doctor_id', 'admission_at', 'discharge_at',
        'status', 'admission_type', 'admission_reason', 'diagnosis', 'discharge_summary', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return ['admission_at' => 'datetime', 'discharge_at' => 'datetime'];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'doctor_id');
    }

    public function caseReference(): BelongsTo
    {
        return $this->belongsTo(CaseReference::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function bedAllotments(): HasMany
    {
        return $this->hasMany(BedAllotment::class);
    }

    public function currentBedAllotment()
    {
        return $this->hasOne(BedAllotment::class)->where('is_active', true)->latestOfMany();
    }
}
