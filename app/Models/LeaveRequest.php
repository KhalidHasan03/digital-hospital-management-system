<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveRequest extends Model
{
    use HasFactory;

    protected $fillable = ['branch_id', 'staff_id', 'leave_type_id', 'from_date', 'to_date', 'days', 'reason', 'status', 'approved_by', 'approved_at', 'admin_note', 'created_by'];

    protected function casts(): array
    {
        return ['from_date' => 'date', 'to_date' => 'date', 'approved_at' => 'datetime'];
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }
}
