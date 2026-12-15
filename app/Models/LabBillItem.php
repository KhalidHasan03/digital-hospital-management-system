<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LabBillItem extends Model
{
    use HasFactory;

    protected $fillable = ['lab_bill_id', 'lab_test_id', 'test_name', 'price', 'report_status', 'collected_at', 'reported_at', 'reported_by', 'result_notes'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'collected_at' => 'datetime', 'reported_at' => 'datetime'];
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(LabBill::class, 'lab_bill_id');
    }

    public function test(): BelongsTo
    {
        return $this->belongsTo(LabTest::class, 'lab_test_id');
    }

    public function results(): HasMany
    {
        return $this->hasMany(LabResult::class);
    }
}
