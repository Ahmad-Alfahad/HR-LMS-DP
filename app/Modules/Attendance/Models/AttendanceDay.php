<?php

namespace App\Modules\Attendance\Models;

use App\Modules\Employee\Models\Employee;
use App\Modules\Organization\Models\Company;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Modules\Attendance\Enums\AttendanceDayStatus;
class AttendanceDay extends Model
{
    protected $fillable = [
        'company_id',
        'employee_id',
        'attendance_date',
        'status',
        'scheduled_start_at',
        'scheduled_end_at',
        'first_punch_at',
        'last_punch_at',
        'scheduled_minutes',
        'worked_minutes',
        'late_minutes',
        'early_leave_minutes',
        'overtime_minutes',
        'calculated_at',
    ];

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
            'scheduled_start_at' => 'immutable_datetime',
            'scheduled_end_at' => 'immutable_datetime',
            'first_punch_at' => 'immutable_datetime',
            'last_punch_at' => 'immutable_datetime',
            'calculated_at' => 'immutable_datetime',
            'status' => AttendanceDayStatus::class,
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(AttendanceCorrection::class);
    }
}
