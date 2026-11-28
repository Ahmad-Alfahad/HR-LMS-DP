<?php

namespace App\Modules\Employee\Services;

use App\Modules\Employee\Models\Employee;
use App\Modules\Employee\Models\EmployeeAssignment;
use App\Modules\Organization\Models\Company;
use App\Modules\Organization\Models\OrganizationalPosition;
use App\Modules\Organization\Models\OrganizationalUnit;
use App\Support\Enums\ActiveStatus;
use Illuminate\Database\QueryException;
use App\Support\Exceptions\ConflictException;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EmployeeAssignmentService
{
    /**
     * Assign an employee who has no overlapping assignment.
     */
    public function assign(
        Employee $employee,
        int $organizationalUnitId,
        ?int $organizationalPositionId,
        CarbonInterface $startDate
    ): EmployeeAssignment {
        return $this->executeSafely(function () use (
            $employee,
            $organizationalUnitId,
            $organizationalPositionId,
            $startDate
        ) {
            return DB::transaction(function () use (
                $employee,
                $organizationalUnitId,
                $organizationalPositionId,
                $startDate
            ) {
                $lockedEmployee = Employee::query()
                    ->lockForUpdate()
                    ->findOrFail($employee->id);

                $date = $startDate->toDateString();

                [$company, $unit, $position] = $this->validateTarget(
                    $lockedEmployee,
                    $organizationalUnitId,
                    $organizationalPositionId,
                    $date
                );

                $this->assertEmployeeAvailable(
                    $lockedEmployee->id,
                    $date
                );

                if ($position !== null) {
                    $this->assertPositionAvailable(
                        $position->id,
                        $date
                    );
                }

                return $this->createAssignment(
                    $lockedEmployee,
                    $company,
                    $unit,
                    $position,
                    $date
                );
            });
        });
    }

    /**
     * Transfer an employee from their current assignment.
     */
    public function transfer(
        Employee $employee,
        int $organizationalUnitId,
        ?int $organizationalPositionId,
        CarbonInterface $startDate
    ): EmployeeAssignment {
        return $this->executeSafely(function () use (
            $employee,
            $organizationalUnitId,
            $organizationalPositionId,
            $startDate
        ) {
            return DB::transaction(function () use (
                $employee,
                $organizationalUnitId,
                $organizationalPositionId,
                $startDate
            ) {
                $lockedEmployee = Employee::query()
                    ->lockForUpdate()
                    ->findOrFail($employee->id);

                $date = $startDate->toDateString();

                $currentAssignment = EmployeeAssignment::query()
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
                        __('employee.assignment.no_current_assignment')
                    );
                }

                if ($date <= $currentAssignment->start_date->toDateString()) {
                    throw ValidationException::withMessages([
                        'start_date' => __('employee.assignment.invalid_transfer_date'),
                    ]);
                }

                [$company, $unit, $position] = $this->validateTarget(
                    $lockedEmployee,
                    $organizationalUnitId,
                    $organizationalPositionId,
                    $date
                );

                // Prevent creating a redundant assignment.
                if (
                    $currentAssignment->organizational_unit_id === $unit->id &&
                    $currentAssignment->organizational_position_id === $organizationalPositionId
                ) {
                    throw new ConflictException(
                        __('employee.assignment.no_changes')
                    );
                }

                // Close the previous assignment.
                $currentAssignment->update([
                    'end_date' => $date,
                ]);

                // Check for other overlapping assignments.
                $this->assertEmployeeAvailable(
                    $lockedEmployee->id,
                    $date,
                    $currentAssignment->id
                );

                if ($position !== null) {
                    $this->assertPositionAvailable(
                        $position->id,
                        $date
                    );
                }

                return $this->createAssignment(
                    $lockedEmployee,
                    $company,
                    $unit,
                    $position,
                    $date
                );
            });
        });
    }

    /**
     * Validate company, organizational unit and position.
     */
    private function validateTarget(
        Employee $employee,
        int $organizationalUnitId,
        ?int $organizationalPositionId,
        string $date
    ): array {
        $company = Company::query()
            ->whereKey($employee->company_id)
            ->lockForUpdate()
            ->firstOrFail();

        if ($company->status !== ActiveStatus::Active) {
            throw ValidationException::withMessages([
                'assignment' => __('employee.assignment.company_inactive'),
            ]);
        }

        $unit = OrganizationalUnit::query()
            ->whereKey($organizationalUnitId)
            ->lockForUpdate()
            ->first();

        if (!$unit || (int) $unit->company_id !== (int) $employee->company_id) {
            throw ValidationException::withMessages([
                'organizational_unit_id' => __('employee.assignment.unit_invalid_company'),
            ]);
        }

        if ($unit->status !== ActiveStatus::Active) {
            throw ValidationException::withMessages([
                'organizational_unit_id' => __('employee.assignment.unit_inactive'),
            ]);
        }

        $unitStartDate = $unit->start_date->toDateString();

        if (
            $date < $unitStartDate ||
            ($unit->end_date !== null &&
                $date >= $unit->end_date->toDateString())
        ) {
            throw ValidationException::withMessages([
                'start_date' => __('employee.assignment.unit_not_valid'),
            ]);
        }

        $position = null;

        if ($organizationalPositionId !== null) {
            $position = OrganizationalPosition::query()
                ->whereKey($organizationalPositionId)
                ->lockForUpdate()
                ->first();

            if (
                !$position ||
                (int) $position->organizational_unit_id !== (int) $unit->id
            ) {
                throw ValidationException::withMessages([
                    'organizational_position_id' => __('employee.assignment.position_invalid_unit'),
                ]);
            }

            if ($position->status !== ActiveStatus::Active) {
                throw ValidationException::withMessages([
                    'organizational_position_id' => __('employee.assignment.position_inactive'),
                ]);
            }
        }

        return [$company, $unit, $position];
    }

    /**
     * Ensure that the employee has no overlapping assignment.
     */
    private function assertEmployeeAvailable(
        int $employeeId,
        string $startDate,
        ?int $excludedAssignmentId = null
    ): void {
        $query = EmployeeAssignment::query()
            ->where('employee_id', $employeeId)
            ->where(function ($query) use ($startDate) {
                $query->whereNull('end_date')
                    ->orWhere('end_date', '>', $startDate);
            });

        if ($excludedAssignmentId !== null) {
            $query->where('id', '!=', $excludedAssignmentId);
        }

        if ($query->exists()) {
            throw new ConflictException(
                __('employee.assignment.employee_overlap')
            );
        }
    }

    /**
     * Ensure that the organizational position is available.
     */
    private function assertPositionAvailable(
        int $positionId,
        string $startDate
    ): void {
        $occupied = EmployeeAssignment::query()
            ->where('organizational_position_id', $positionId)
            ->where(function ($query) use ($startDate) {
                $query->whereNull('end_date')
                    ->orWhere('end_date', '>', $startDate);
            })
            ->exists();

        if ($occupied) {
            throw new ConflictException(
                __('employee.assignment.position_occupied')
            );
        }
    }

    /**
     * Create a new assignment.
     */
    private function createAssignment(
        Employee $employee,
        Company $company,
        OrganizationalUnit $unit,
        ?OrganizationalPosition $position,
        string $startDate
    ): EmployeeAssignment {
        return EmployeeAssignment::create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'organizational_unit_id' => $unit->id,
            'organizational_position_id' => $position?->id,
            'start_date' => $startDate,

            // The assignment cannot extend beyond the unit's validity.
            'end_date' => $unit->end_date?->toDateString(),
        ]);
    }

    /**
     * Convert PostgreSQL exclusion violations into validation errors.
     */
    /**
     * Convert PostgreSQL exclusion violations into conflict exceptions.
     */
    private function executeSafely(callable $callback): EmployeeAssignment
    {
        try {
            return $callback();
        } catch (QueryException $exception) {
            $sqlState = $exception->errorInfo[0] ?? $exception->getCode();

            if ($sqlState === '23P01') {
                throw new ConflictException(
                    __('employee.assignment.database_conflict')
                );
            }

            throw $exception;
        }
    }
}
