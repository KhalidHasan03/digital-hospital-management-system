<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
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

    public function branchAccesses(): HasMany
    {
        return $this->hasMany(PatientBranchAccess::class);
    }

    public function accessibleBranches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class, 'patient_branch_accesses')->withTimestamps();
    }

    public function hasBranchAccess(?int $branchId): bool
    {
        if (! $branchId) {
            return ! Branch::query()->where('is_active', true)->exists();
        }

        if ((int) $this->branch_id === (int) $branchId) {
            return true;
        }

        if ($this->relationLoaded('branchAccesses')) {
            return $this->branchAccesses->contains(fn ($access) => (int) $access->branch_id === (int) $branchId);
        }

        return $this->branchAccesses()->where('branch_id', $branchId)->exists();
    }

    public function scopeAccessibleFromBranch($query, ?int $branchId)
    {
        if (! $branchId) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function ($q) use ($branchId) {
            $q->where('branch_id', $branchId)
                ->orWhereHas('branchAccesses', fn ($access) => $access->where('branch_id', $branchId));
        });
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
