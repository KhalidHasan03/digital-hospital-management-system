<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BloodDonor extends Model
{
    use HasFactory;

    protected $fillable = ['branch_id', 'donor_no', 'name', 'blood_group_id', 'gender', 'dob', 'phone', 'address', 'last_donated_at', 'is_active'];

    protected function casts(): array
    {
        return ['dob' => 'date', 'last_donated_at' => 'date', 'is_active' => 'boolean'];
    }

    public function bloodGroup(): BelongsTo
    {
        return $this->belongsTo(BloodGroup::class);
    }
}
