<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Visitor extends Model
{
    use HasFactory;

    protected $fillable = ['branch_id', 'name', 'phone', 'purpose', 'related_to', 'patient_id', 'visited_at', 'out_at', 'notes', 'created_by'];

    protected function casts(): array
    {
        return ['visited_at' => 'datetime', 'out_at' => 'datetime'];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
