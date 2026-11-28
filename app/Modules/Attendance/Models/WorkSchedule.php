<?php

namespace App\Modules\Attendance\Models;

use App\Modules\Organization\Models\Company;
use App\Modules\Attendance\Models\EmployeeWorkSchedule;
use App\Support\Enums\ActiveStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkSchedule extends Model
{
    protected $fillable = [
        'company_id',
        'name',
        'code',
        'start_time',
        'end_time',
        'break_duration',
        'working_days',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'working_days' => 'array',
            'status' => ActiveStatus::class,
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function employeeWorkSchedules(): HasMany
    {
        return $this->hasMany(EmployeeWorkSchedule::class);
    }
}