<?php

namespace App\Modules\Employee\Http\Controllers\Api\V1;

use App\Modules\Employee\Http\Requests\StoreEmployeeRequest;
use App\Modules\Employee\Http\Requests\UpdateEmployeeRequest;
use App\Modules\Employee\Http\Resources\EmployeeResource;
use App\Modules\Employee\Services\EmployeeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Modules\Employee\Models\Employee;

class EmployeeController
{
    public function __construct(
        private readonly EmployeeService $employeeService
    ) {}

    /**
     * Display a paginated listing of employees.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $employees = $this->employeeService->paginate(
            (int) ($validated['per_page'] ?? 15)
        );

        return EmployeeResource::collection($employees)
            ->additional([
                'success' => true,
            ]);
    }

    /**
     * Store a newly created employee.
     */
    public function store(StoreEmployeeRequest $request): JsonResponse
    {
        $employee = $this->employeeService->create(
            $request->validated()
        );

        return (new EmployeeResource($employee))
            ->additional([
                'success' => true,
                'message' => 'Employee created successfully.',
            ])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified employee.
     */
    public function show(Employee $employee): EmployeeResource
    {
        $employee = $this->employeeService->findOrFail($employee->id);

        return (new EmployeeResource($employee))
            ->additional([
                'success' => true,
            ]);
    }
    /**
     * Update the specified employee.
     */
    public function update(
        UpdateEmployeeRequest $request,
        Employee $employee
    ): EmployeeResource {
        $updatedEmployee = $this->employeeService->update(
            $employee,
            $request->validated()
        );

        return (new EmployeeResource($updatedEmployee))
            ->additional([
                'success' => true,
                'message' => 'Employee updated successfully.',
            ]);
    }
}
