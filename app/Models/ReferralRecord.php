<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferralRecord extends Model
{
    use HasFactory;

    protected $fillable = ['referral_person_id', 'patient_id', 'invoice_id', 'invoice_amount', 'commission_percent', 'commission_amount', 'status', 'paid_at', 'note', 'created_by'];

    protected function casts(): array
    {
        return ['invoice_amount' => 'decimal:2', 'commission_percent' => 'decimal:2', 'commission_amount' => 'decimal:2', 'paid_at' => 'date'];
    }

    public function referralPerson(): BelongsTo
    {
        return $this->belongsTo(ReferralPerson::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
