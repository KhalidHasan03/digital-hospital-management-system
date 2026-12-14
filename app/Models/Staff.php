<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Staff extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id', 'branch_id', 'employee_no', 'name', 'email', 'phone', 'gender', 'dob',
        'department_id', 'designation_id', 'specialization_id', 'is_doctor', 'consultation_fee',
        'is_active', 'photo_path', 'joined_on',
    ];

    protected function casts(): array
    {
        return [
            'dob' => 'date',
            'joined_on' => 'date',
            'is_doctor' => 'boolean',
            'is_active' => 'boolean',
            'consultation_fee' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class);
    }

    public function specialization(): BelongsTo
    {
        return $this->belongsTo(Specialization::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
