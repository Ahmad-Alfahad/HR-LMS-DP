<?php

namespace App\Modules\Attendance\Services;

use App\Modules\Attendance\Models\WorkSchedule;
use App\Modules\Organization\Models\Company;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WorkScheduleService
{
    public function paginate(
        int $companyId,
        int $perPage = 15
    ): LengthAwarePaginator {
        return WorkSchedule::query()
            ->where('company_id', $companyId)
            ->with('company')
            ->latest('id')
            ->paginate(min(max($perPage, 1), 100));
    }

    public function findOrFail(
        int $companyId,
        int $id
    ): WorkSchedule {
        return WorkSchedule::query()
            ->where('company_id', $companyId)
            ->with('company')
            ->findOrFail($id);
    }

    public function create(array $data): WorkSchedule
    {
        return DB::transaction(function () use ($data) {
            $company = Company::query()
                ->whereKey($data['company_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($company->status !== \App\Support\Enums\ActiveStatus::Active) {
                throw ValidationException::withMessages([
                    'company_id' => 'Cannot create a work schedule for an inactive company.',
                ]);
            }

            $schedule = WorkSchedule::create(
                Arr::only($data, [
                    'company_id',
                    'name',
                    'code',
                    'start_time',
                    'end_time',
                    'break_duration',
                    'working_days',
                    'status',
                ])
            );

            return $schedule->load('company');
        });
    }

    public function update(
        int $companyId,
        int $id,
        array $data
    ): WorkSchedule {
        return DB::transaction(function () use ($companyId, $id, $data) {
            $schedule = WorkSchedule::query()
                ->where('company_id', $companyId)
                ->lockForUpdate()
                ->findOrFail($id);

            $hasAssignments = $schedule->employeeWorkSchedules()->exists();

            $scheduleDefinitionFields = [
                'start_time',
                'end_time',
                'break_duration',
                'working_days',
            ];

            if (
                $hasAssignments &&
                Arr::hasAny($data, $scheduleDefinitionFields)
            ) {
                throw ValidationException::withMessages([
                    'work_schedule' => 'Cannot change schedule working hours or days after it has been assigned to employees. Create a new work schedule instead.',
                ]);
            }

            $schedule->update(
                Arr::only($data, [
                    'name',
                    'code',
                    'start_time',
                    'end_time',
                    'break_duration',
                    'working_days',
                    'status',
                ])
            );

            return $schedule->load('company');
        });
    }
}
