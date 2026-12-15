<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LabResult extends Model
{
    use HasFactory;

    protected $fillable = ['lab_bill_item_id', 'lab_test_parameter_id', 'parameter_name', 'reference_range', 'unit', 'result_value', 'remark'];

    public function item(): BelongsTo
    {
        return $this->belongsTo(LabBillItem::class, 'lab_bill_item_id');
    }

    public function parameter(): BelongsTo
    {
        return $this->belongsTo(LabTestParameter::class, 'lab_test_parameter_id');
    }
}
