<?php

namespace App\Models;

use App\Models\Concerns\HasBranchScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PharmacySaleReturn extends Model
{
    use HasBranchScope;
    use HasFactory;

    protected $fillable = ['branch_id', 'return_no', 'pharmacy_sale_id', 'patient_id', 'invoice_id', 'payment_id', 'return_date', 'subtotal', 'tax_amount', 'net_amount', 'reason', 'created_by'];

    protected function casts(): array
    {
        return ['return_date' => 'date', 'subtotal' => 'decimal:2', 'tax_amount' => 'decimal:2', 'net_amount' => 'decimal:2'];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(PharmacySale::class, 'pharmacy_sale_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PharmacySaleReturnItem::class);
    }
}
