<?php

namespace App\Models;

use App\Models\Concerns\HasBranchScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicineBatch extends Model
{
    use HasBranchScope;
    use HasFactory;

    protected $fillable = ['branch_id', 'medicine_id', 'batch_no', 'expiry_date', 'purchase_price', 'sale_price', 'tax_percent', 'stock_qty', 'sold_qty', 'is_active'];

    protected function casts(): array
    {
        return [
            'expiry_date' => 'date',
            'purchase_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'tax_percent' => 'decimal:2',
            'stock_qty' => 'decimal:2',
            'sold_qty' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }
}
