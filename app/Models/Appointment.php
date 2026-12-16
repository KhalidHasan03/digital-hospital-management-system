<?php

namespace App\Models;

use App\Models\Concerns\HasBranchScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Appointment extends Model
{
    use HasBranchScope;
    use HasFactory;

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_CHECKED_IN = 'checked_in';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_NO_SHOW = 'no_show';

    /**
     * Explicit allowed status transitions.
     * scheduled  -> checked_in, cancelled, no_show
     * checked_in -> completed, cancelled, no_show
     * completed  -> (terminal)
     * cancelled  -> (terminal)
     * no_show    -> (terminal)
     */
    public const STATUS_TRANSITIONS = [
        self::STATUS_SCHEDULED => [self::STATUS_CHECKED_IN, self::STATUS_CANCELLED, self::STATUS_NO_SHOW],
        self::STATUS_CHECKED_IN => [self::STATUS_COMPLETED, self::STATUS_CANCELLED, self::STATUS_NO_SHOW],
        self::STATUS_COMPLETED => [],
        self::STATUS_CANCELLED => [],
        self::STATUS_NO_SHOW => [],
    ];

    protected $fillable = [
        'branch_id', 'appointment_no', 'patient_id', 'doctor_id', 'doctor_schedule_id', 'case_reference_id', 'invoice_id',
        'appointment_date', 'start_time', 'end_time', 'queue_token', 'status', 'source', 'fee', 'reason', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return ['appointment_date' => 'date', 'fee' => 'decimal:2'];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'doctor_id');
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(DoctorSchedule::class, 'doctor_schedule_id');
    }

    public function caseReference(): BelongsTo
    {
        return $this->belongsTo(CaseReference::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function canTransitionTo(string $status): bool
    {
        $allowed = self::STATUS_TRANSITIONS[$this->status] ?? [];

        return in_array($status, $allowed, true);
    }
}
