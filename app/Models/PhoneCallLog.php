<?php

namespace App\Models;

use App\Models\Concerns\HasBranchScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PhoneCallLog extends Model
{
    use HasBranchScope;
    use HasFactory;

    protected $fillable = ['branch_id', 'name', 'phone', 'call_date', 'call_type', 'duration', 'subject', 'note', 'created_by'];

    protected function casts(): array
    {
        return ['call_date' => 'date'];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
