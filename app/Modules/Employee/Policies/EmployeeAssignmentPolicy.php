<?php

namespace App\Modules\Employee\Policies;

use App\Modules\Employee\Models\Employee;
use App\Modules\Employee\Models\EmployeeAssignment;
use App\Models\User;

class EmployeeAssignmentPolicy
{
    public function create(User $user, Employee $employee): bool
    {
        return $user->can('employee.assignments.create');
    }

    public function transfer(User $user, Employee $employee): bool
    {
        return $user->can('employee.assignments.transfer');
    }
}