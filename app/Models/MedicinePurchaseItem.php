<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicinePurchaseItem extends Model
{
    use HasFactory;

    protected $fillable = ['medicine_purchase_id', 'medicine_id', 'medicine_batch_id', 'batch_no', 'expiry_date', 'quantity', 'purchase_price', 'sale_price', 'tax_percent', 'amount'];

    protected function casts(): array
    {
        return ['expiry_date' => 'date', 'quantity' => 'decimal:2', 'purchase_price' => 'decimal:2', 'sale_price' => 'decimal:2', 'tax_percent' => 'decimal:2', 'amount' => 'decimal:2'];
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(MedicinePurchase::class, 'medicine_purchase_id');
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(MedicineBatch::class, 'medicine_batch_id');
    }
}
