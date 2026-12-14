<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Charge extends Model
{
    use HasFactory;

    protected $fillable = ['charge_category_id', 'name', 'standard_charge', 'tax_percent', 'tpa_charge', 'is_active'];

    protected function casts(): array
    {
        return ['standard_charge' => 'decimal:2', 'tax_percent' => 'decimal:2', 'tpa_charge' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ChargeCategory::class, 'charge_category_id');
    }
}
