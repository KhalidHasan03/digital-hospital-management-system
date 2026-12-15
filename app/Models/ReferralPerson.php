<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReferralPerson extends Model
{
    use HasFactory;

    protected $table = 'referral_persons';

    protected $fillable = ['name', 'phone', 'commission_percent', 'is_active'];

    protected function casts(): array
    {
        return ['commission_percent' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(ReferralRecord::class);
    }
}
