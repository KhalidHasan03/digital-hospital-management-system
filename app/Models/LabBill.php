<?php

namespace App\Models;

use App\Models\Concerns\HasBranchScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LabBill extends Model
{
    use HasBranchScope;
    use HasFactory;

    protected $fillable = ['branch_id', 'bill_no', 'lab_type', 'patient_id', 'case_reference_id', 'prescription_id', 'doctor_id', 'tpa_enabled', 'tpa_organization_id', 'invoice_id', 'bill_date', 'subtotal', 'discount_percent', 'discount_amount', 'tax_amount', 'net_amount', 'status', 'notes', 'created_by'];

    protected function casts(): array
    {
        return ['bill_date' => 'date', 'tpa_enabled' => 'boolean', 'subtotal' => 'decimal:2', 'discount_percent' => 'decimal:2', 'discount_amount' => 'decimal:2', 'tax_amount' => 'decimal:2', 'net_amount' => 'decimal:2'];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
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

    public function prescription(): BelongsTo
    {
        return $this->belongsTo(Prescription::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(LabBillItem::class);
    }

    public function tpaOrganization(): BelongsTo
    {
        return $this->belongsTo(TpaOrganization::class);
    }
}
