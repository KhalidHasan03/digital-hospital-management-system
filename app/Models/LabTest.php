<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LabTest extends Model
{
    use HasFactory;

    protected $fillable = ['branch_id', 'lab_test_category_id', 'lab_type', 'name', 'code', 'standard_charge', 'report_days', 'is_active'];

    protected function casts(): array
    {
        return ['standard_charge' => 'decimal:2', 'is_active' => 'boolean', 'report_days' => 'integer'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(LabTestCategory::class, 'lab_test_category_id');
    }

    public function parameters(): HasMany
    {
        return $this->hasMany(LabTestParameter::class)->orderBy('sort_order');
    }
}
