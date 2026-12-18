<?php

namespace App\Models;

use App\Models\Concerns\HasBranchScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BloodBag extends Model
{
    use HasBranchScope;
    use HasFactory;

    protected $fillable = ['branch_id', 'blood_donation_id', 'bag_no', 'blood_group_id', 'blood_component_id', 'collected_at', 'expiry_date', 'status', 'quantity_ml', 'notes'];

    protected function casts(): array
    {
        return ['collected_at' => 'date', 'expiry_date' => 'date', 'quantity_ml' => 'decimal:2'];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function bloodGroup(): BelongsTo
    {
        return $this->belongsTo(BloodGroup::class);
    }

    public function component(): BelongsTo
    {
        return $this->belongsTo(BloodComponent::class, 'blood_component_id');
    }

    public function donation(): BelongsTo
    {
        return $this->belongsTo(BloodDonation::class, 'blood_donation_id');
    }
}
