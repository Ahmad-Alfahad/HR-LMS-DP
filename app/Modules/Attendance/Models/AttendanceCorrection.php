<?php

namespace App\Modules\Attendance\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Organization\Models\Company;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Modules\Attendance\Enums\AttendanceCorrectionStatus;
class AttendanceCorrection extends Model
{
    protected $fillable = [
        'company_id',
        'attendance_day_id',
        'requested_by',
        'reviewed_by',
        'requested_first_punch_at',
        'requested_last_punch_at',
        'reason',
        'status',
        'reviewed_at',
        'review_notes',
    ];

    protected function casts(): array
    {
        return [
            'requested_first_punch_at' => 'immutable_datetime',
            'requested_last_punch_at' => 'immutable_datetime',
            'reviewed_at' => 'immutable_datetime',
            'status' => AttendanceCorrectionStatus::class,
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function attendanceDay(): BelongsTo
    {
        return $this->belongsTo(AttendanceDay::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}