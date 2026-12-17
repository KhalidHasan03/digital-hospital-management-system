<?php

namespace App\Models;

use App\Models\Concerns\HasBranchScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Bill extends Model
{
    use HasBranchScope;
    use HasFactory;

    protected $fillable = ['branch_id', 'bill_no', 'patient_id', 'case_reference_id', 'invoice_id', 'visit_type', 'bill_date', 'status', 'notes', 'created_by'];

    protected function casts(): array
    {
        return ['bill_date' => 'date'];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function caseReference(): BelongsTo
    {
        return $this->belongsTo(CaseReference::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class, 'bill_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
