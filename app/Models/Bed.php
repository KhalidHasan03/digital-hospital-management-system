<?php

namespace App\Models;

use App\Models\Concerns\HasBranchScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Bed extends Model
{
    use HasBranchScope;
    use HasFactory;

    protected $fillable = ['branch_id', 'name', 'bed_group_id', 'bed_type_id', 'daily_charge', 'status', 'is_active'];

    protected function casts(): array
    {
        return ['daily_charge' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function bedGroup(): BelongsTo
    {
        return $this->belongsTo(BedGroup::class);
    }

    public function bedType(): BelongsTo
    {
        return $this->belongsTo(BedType::class);
    }
}
