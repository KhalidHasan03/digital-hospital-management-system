<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MedicinePurchase extends Model
{
    use HasFactory;

    protected $fillable = ['branch_id', 'purchase_no', 'supplier_id', 'purchase_date', 'reference_no', 'total_amount', 'notes', 'created_by'];

    protected function casts(): array
    {
        return ['purchase_date' => 'date', 'total_amount' => 'decimal:2'];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(MedicinePurchaseItem::class);
    }
}
