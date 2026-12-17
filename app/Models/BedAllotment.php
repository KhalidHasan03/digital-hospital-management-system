<?php

namespace App\Models;

use App\Models\Concerns\HasBranchScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BedAllotment extends Model
{
    use HasBranchScope;
    use HasFactory;

    protected $fillable = [
        'branch_id', 'ipd_admission_id', 'bed_id', 'patient_id', 'allotted_from', 'allotted_to', 'is_active', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return ['allotted_from' => 'datetime', 'allotted_to' => 'datetime', 'is_active' => 'boolean'];
    }

    public function admission(): BelongsTo
    {
        return $this->belongsTo(IpdAdmission::class, 'ipd_admission_id');
    }

    public function bed(): BelongsTo
    {
        return $this->belongsTo(Bed::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
