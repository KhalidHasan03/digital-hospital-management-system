<?php

namespace App\Models;

use App\Models\Concerns\HasBranchScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BirthRecord extends Model
{
    use HasBranchScope;
    use HasFactory;

    protected $fillable = ['branch_id', 'certificate_no', 'child_name', 'gender', 'birth_at', 'place', 'mother_patient_id', 'father_name', 'doctor_id', 'weight_kg', 'note', 'created_by'];

    protected function casts(): array
    {
        return ['birth_at' => 'datetime', 'weight_kg' => 'decimal:2'];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function mother(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'mother_patient_id');
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'doctor_id');
    }
}
