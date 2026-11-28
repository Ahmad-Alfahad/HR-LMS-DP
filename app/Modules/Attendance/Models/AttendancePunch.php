<?php

namespace App\Modules\Attendance\Models;

use App\Modules\Employee\Models\Employee;
use App\Modules\Identity\Models\User;
use App\Modules\Organization\Models\Company;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Modules\Attendance\Enums\PunchType;
use App\Modules\Attendance\Enums\PunchSource;

class AttendancePunch extends Model
{
    protected $fillable = [
        'company_id',
        'employee_id',
        'recorded_by',
        'punched_at',
        'type',
        'source',
        'source_reference',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'punched_at' => 'immutable_datetime',
            'type' => PunchType::class,
            'source' => PunchSource::class,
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

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
