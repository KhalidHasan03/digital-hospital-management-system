<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BloodIssueItem extends Model
{
    use HasFactory;

    protected $fillable = ['blood_issue_id', 'blood_bag_id', 'amount'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    public function issue(): BelongsTo
    {
        return $this->belongsTo(BloodIssue::class, 'blood_issue_id');
    }

    public function bag(): BelongsTo
    {
        return $this->belongsTo(BloodBag::class, 'blood_bag_id');
    }
}
