<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientRecordAccessLog extends Model
{
    protected $fillable = ['patient_id', 'branch_id', 'user_id', 'action', 'ip_address', 'user_agent', 'meta', 'accessed_at'];

    protected function casts(): array
    {
        return ['meta' => 'array', 'accessed_at' => 'datetime'];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
