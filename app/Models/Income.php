<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Income extends Model
{
    use HasFactory;

    protected $fillable = ['branch_id', 'income_head_id', 'name', 'invoice_no', 'date', 'amount', 'attachment_path', 'note', 'created_by'];

    protected function casts(): array
    {
        return ['date' => 'date', 'amount' => 'decimal:2'];
    }

    public function head(): BelongsTo
    {
        return $this->belongsTo(IncomeHead::class, 'income_head_id');
    }
}
