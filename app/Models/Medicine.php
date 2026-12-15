<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Medicine extends Model
{
    use HasFactory;

    protected $fillable = ['branch_id', 'medicine_category_id', 'medicine_company_id', 'name', 'generic_name', 'unit', 'selling_price', 'tax_percent', 'min_stock_level', 'reorder_level', 'is_active'];

    protected function casts(): array
    {
        return ['selling_price' => 'decimal:2', 'tax_percent' => 'decimal:2', 'is_active' => 'boolean', 'min_stock_level' => 'integer', 'reorder_level' => 'integer'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MedicineCategory::class, 'medicine_category_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(MedicineCompany::class, 'medicine_company_id');
    }

    public function batches(): HasMany
    {
        return $this->hasMany(MedicineBatch::class);
    }
}
