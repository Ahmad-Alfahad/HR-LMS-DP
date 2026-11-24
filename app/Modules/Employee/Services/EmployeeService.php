<?php

namespace App\Modules\Employee\Services;

use App\Modules\Employee\Models\Employee;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EmployeeService
{
    /**
     * Retrieve a paginated list of employees.
     */
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        $perPage = min(max($perPage, 1), 100);

        return Employee::query()
            ->with([
                'user:id,name,email',
                'company:id,name,code',
            ])
            ->latest('id')
            ->paginate($perPage);
    }

    /**
     * Retrieve an employee by ID.
     */
    public function findOrFail(int $id): Employee
    {
        return Employee::query()
            ->with([
                'user:id,name,email',
                'company:id,name,code',
            ])
            ->findOrFail($id);
    }

    /**
     * Create a new employee.
     */
    public function create(array $data): Employee
    {
        $employee = Employee::query()->create(
            Arr::only($data, [
                'company_id',
                'user_id',
                'employee_number',
                'first_name',
                'middle_name',
                'last_name',
                'date_of_birth',
            ])
        );

        return $employee->load([
            'user:id,name,email',
            'company:id,name,code',
        ]);
    }

    /**
     * Update an existing employee.
     */
    public function update(Employee $employee, array $data): Employee
    {
        $employee->update(
            Arr::only($data, [
                'employee_number',
                'first_name',
                'middle_name',
                'last_name',
                'date_of_birth',
            ])
        );

        return $employee->load([
            'user:id,name,email',
            'company:id,name,code',
        ]);
    }
}