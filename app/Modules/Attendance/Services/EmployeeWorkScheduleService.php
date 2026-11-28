<?php

namespace App\Modules\Attendance\Services;

use App\Modules\Attendance\Models\EmployeeWorkSchedule;
use App\Modules\Attendance\Models\WorkSchedule;
use App\Modules\Employee\Models\Employee;
use App\Modules\Organization\Models\Company;
use App\Support\Enums\ActiveStatus;
use App\Support\Exceptions\ConflictException;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EmployeeWorkScheduleService
{
    public function assign(
        Employee $employee,
        int $workScheduleId,
        CarbonInterface $startDate
    ): EmployeeWorkSchedule {
        return $this->executeSafely(function () use (
            $employee,
            $workScheduleId,
            $startDate
        ) {
            return DB::transaction(function () use (
                $employee,
                $workScheduleId,
                $startDate
            ) {
                // Lock employee.
                $lockedEmployee = Employee::query()
                    ->lockForUpdate()
                    ->findOrFail($employee->id);

                // Lock and validate company.
                $company = Company::query()
                    ->whereKey($lockedEmployee->company_id)
                    ->sharedLock()
                    ->firstOrFail();

                if ($company->status !== ActiveStatus::Active) {
                    throw ValidationException::withMessages([
                        'company_id' => 'Cannot assign a work schedule to an employee belonging to an inactive company.',
                    ]);
                }

                // Lock and validate target work schedule.
                $schedule = WorkSchedule::query()
                    ->where('company_id', $company->id)
                    ->whereKey($workScheduleId)
                    ->sharedLock()
                    ->first();

                if (!$schedule) {
                    throw ValidationException::withMessages([
                        'work_schedule_id' => 'The selected work schedule does not belong to the employee company.',
                    ]);
                }

                if ($schedule->status !== ActiveStatus::Active) {
                    throw ValidationException::withMessages([
                        'work_schedule_id' => 'Cannot assign an inactive work schedule.',
                    ]);
                }

                $date = $startDate->toDateString();

                // Check for existing assignments that overlap
                // with the new open-ended assignment.
                $hasOverlappingAssignment = EmployeeWorkSchedule::query()
                    ->where('company_id', $company->id)
                    ->where('employee_id', $lockedEmployee->id)
                    ->where(function ($query) use ($date) {
                        $query->whereNull('end_date')
                            ->orWhere('end_date', '>', $date);
                    })
                    ->exists();

                if ($hasOverlappingAssignment) {
                    throw new ConflictException(
                        'The employee already has an overlapping work schedule assignment.'
                    );
                }

                // Create assignment.
                $assignment = EmployeeWorkSchedule::create([
                    'company_id' => $company->id,
                    'employee_id' => $lockedEmployee->id,
                    'work_schedule_id' => $schedule->id,
                    'start_date' => $date,
                    'end_date' => null,
                ]);

                return $assignment->load([
                    'company',
                    'employee',
                    'workSchedule',
                ]);
            });
        });
    }

    private function executeSafely(
        callable $callback
    ): EmployeeWorkSchedule {
        try {
            return $callback();
        } catch (QueryException $exception) {
            $sqlState = $exception->errorInfo[0] ?? $exception->getCode();

            if ($sqlState === '23P01') {
                throw new ConflictException(
                    'The employee already has an overlapping work schedule assignment.'
                );
            }

            throw $exception;
        }
    }

    public function transfer(
        Employee $employee,
        int $workScheduleId,
        CarbonInterface $startDate
    ): EmployeeWorkSchedule {
        return $this->executeSafely(function () use (
            $employee,
            $workScheduleId,
            $startDate
        ) {
            return DB::transaction(function () use (
                $employee,
                $workScheduleId,
                $startDate
            ) {
                // Lock employee.
                $lockedEmployee = Employee::query()
                    ->lockForUpdate()
                    ->findOrFail($employee->id);

                // Lock and validate company.
                $company = Company::query()
                    ->whereKey($lockedEmployee->company_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($company->status !== ActiveStatus::Active) {
                    throw ValidationException::withMessages([
                        'company_id' => 'Cannot transfer an employee belonging to an inactive company.',
                    ]);
                }

                // Lock and validate target work schedule.
                $schedule = WorkSchedule::query()
                    ->where('company_id', $company->id)
                    ->whereKey($workScheduleId)
                    ->lockForUpdate()
                    ->first();

                if (!$schedule) {
                    throw ValidationException::withMessages([
                        'work_schedule_id' => 'The selected work schedule does not belong to the employee company.',
                    ]);
                }

                if ($schedule->status !== ActiveStatus::Active) {
                    throw ValidationException::withMessages([
                        'work_schedule_id' => 'Cannot transfer an employee to an inactive work schedule.',
                    ]);
                }

                $date = $startDate->toDateString();

                // Find and lock the current assignment.
                $currentAssignment = EmployeeWorkSchedule::query()
                    ->where('company_id', $company->id)
                    ->where('employee_id', $lockedEmployee->id)
                    ->where('start_date', '<=', $date)
                    ->where(function ($query) use ($date) {
                        $query->whereNull('end_date')
                            ->orWhere('end_date', '>', $date);
                    })
                    ->lockForUpdate()
                    ->first();

                if (!$currentAssignment) {
                    throw new ConflictException(
                        'The employee has no active work schedule assignment on the specified transfer date.'
                    );
                }

                // Validate transfer date.
                if ($date <= $currentAssignment->start_date->toDateString()) {
                    throw ValidationException::withMessages([
                        'start_date' => 'The transfer date must be after the current assignment start date.',
                    ]);
                }

                // Prevent redundant transfer.
                if ((int) $currentAssignment->work_schedule_id === (int) $schedule->id) {
                    throw new ConflictException(
                        'The employee is already assigned to the selected work schedule.'
                    );
                }

                                $hasFutureAssignment = EmployeeWorkSchedule::query()
                    ->where('company_id', $company->id)
                    ->where('employee_id', $lockedEmployee->id)
                    ->where('start_date', '>', $date)
                    ->exists();

                if ($hasFutureAssignment) {
                    throw new ConflictException(
                        'The employee has a future work schedule assignment. Resolve it before transferring.'
                    );
                }

                // Close the current assignment.
                $currentAssignment->update([
                    'end_date' => $date,
                ]);

                // Create the new assignment.
                $assignment = EmployeeWorkSchedule::create([
                    'company_id' => $company->id,
                    'employee_id' => $lockedEmployee->id,
                    'work_schedule_id' => $schedule->id,
                    'start_date' => $date,
                    'end_date' => null,
                ]);



                return $assignment->load([
                    'company',
                    'employee',
                    'workSchedule',
                ]);
            });
        });
    }
}
