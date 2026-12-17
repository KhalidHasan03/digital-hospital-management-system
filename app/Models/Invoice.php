<?php

namespace App\Models;

use App\Models\Concerns\HasBranchScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use HasBranchScope;
    use HasFactory;

    protected $fillable = [
        'branch_id', 'invoice_no', 'bill_id', 'patient_id', 'case_reference_id', 'invoice_date',
        'subtotal', 'discount_percent', 'discount_amount', 'tax_percent', 'tax_amount',
        'gross_amount', 'net_amount', 'paid_amount', 'due_amount', 'refund_amount',
        'status', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'subtotal' => 'decimal:2', 'discount_percent' => 'decimal:2', 'discount_amount' => 'decimal:2',
            'tax_percent' => 'decimal:2', 'tax_amount' => 'decimal:2', 'gross_amount' => 'decimal:2',
            'net_amount' => 'decimal:2', 'paid_amount' => 'decimal:2', 'due_amount' => 'decimal:2', 'refund_amount' => 'decimal:2',
        ];
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function caseReference(): BelongsTo
    {
        return $this->belongsTo(CaseReference::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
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
