<?php

namespace App\Models;

use App\Models\Concerns\HasBranchScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OpdCheckup extends Model
{
    use HasBranchScope;
    use HasFactory;

    protected $fillable = [
        'branch_id', 'opd_visit_id', 'case_reference_id', 'patient_id', 'doctor_id', 'checkup_no',
        'height_cm', 'weight_kg', 'bp', 'pulse', 'temperature', 'symptoms', 'findings', 'advice', 'next_visit_date', 'created_by',
    ];

    protected function casts(): array
    {
        return ['next_visit_date' => 'date', 'height_cm' => 'decimal:2', 'weight_kg' => 'decimal:2', 'temperature' => 'decimal:2'];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(OpdVisit::class, 'opd_visit_id');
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
}
