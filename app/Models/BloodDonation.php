<?php

namespace App\Models;

use App\Models\Concerns\HasBranchScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BloodDonation extends Model
{
    use HasBranchScope;
    use HasFactory;

    protected $fillable = ['branch_id', 'blood_donor_id', 'blood_group_id', 'donated_at', 'bag_no', 'quantity_ml', 'notes', 'created_by'];

    protected function casts(): array
    {
        return ['donated_at' => 'date', 'quantity_ml' => 'decimal:2'];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(BloodDonor::class, 'blood_donor_id');
    }

    public function bloodGroup(): BelongsTo
    {
        return $this->belongsTo(BloodGroup::class);
    }
}
