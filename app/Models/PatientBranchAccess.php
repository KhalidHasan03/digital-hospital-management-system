<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientBranchAccess extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_id',
        'branch_id',
        'access_type',
        'granted_by',
        'granted_at',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'granted_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function granter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }
}
