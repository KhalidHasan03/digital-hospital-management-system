<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Patient extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'branch_id', 'patient_no', 'name', 'guardian_name', 'gender', 'dob', 'blood_group', 'marital_status',
        'phone', 'alt_phone', 'email', 'address', 'national_id', 'allergies', 'remarks', 'photo_path',
        'barcode_path', 'qr_code_path', 'tpa_organization_id', 'tpa_member_no', 'tpa_validity',
        'is_dead', 'is_active', 'username', 'password',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'dob' => 'date',
            'tpa_validity' => 'date',
            'is_dead' => 'boolean',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function tpaOrganization(): BelongsTo
    {
        return $this->belongsTo(TpaOrganization::class);
    }

    public function isDeceased(): bool
    {
        return (bool) $this->is_dead;
    }

    public function canReceiveClinicalServices(): bool
    {
        return $this->is_active && ! $this->is_dead && $this->deleted_at === null;
    }

    public function scopeAlive($query)
    {
        return $query->where('is_dead', false);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
