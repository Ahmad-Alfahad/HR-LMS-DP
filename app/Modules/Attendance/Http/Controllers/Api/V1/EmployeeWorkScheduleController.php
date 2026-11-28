<?php

namespace App\Modules\Attendance\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Attendance\Http\Requests\StoreEmployeeWorkScheduleRequest;
use App\Modules\Attendance\Http\Resources\EmployeeWorkScheduleResource;
use App\Modules\Attendance\Services\EmployeeWorkScheduleService;
use App\Modules\Employee\Models\Employee;
use App\Support\Http\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

class EmployeeWorkScheduleController extends Controller
{
    public function __construct(
        private readonly EmployeeWorkScheduleService $employeeWorkScheduleService
    ) {}

    public function assign(
        StoreEmployeeWorkScheduleRequest $request,
        int $company_id,
        int $employee
    ): JsonResponse {
        $employeeModel = Employee::query()
            ->where('company_id', $company_id)
            ->findOrFail($employee);

        $data = $request->validated();

        $assignment = $this->employeeWorkScheduleService->assign(
            $employeeModel,
            $data['work_schedule_id'],
            Carbon::parse($data['start_date'])
        );

        return ApiResponse::success(
            (new EmployeeWorkScheduleResource($assignment))->resolve($request),
            'Work schedule assigned successfully.',
            201
        );
    }

    public function transfer(
        StoreEmployeeWorkScheduleRequest $request,
        int $company_id,
        int $employee
    ): JsonResponse {
        $employeeModel = Employee::query()
            ->where('company_id', $company_id)
            ->findOrFail($employee);

        $data = $request->validated();

        $assignment = $this->employeeWorkScheduleService->transfer(
            $employeeModel,
            $data['work_schedule_id'],
            Carbon::parse($data['start_date'])
        );

        return ApiResponse::success(
            (new EmployeeWorkScheduleResource($assignment))->resolve($request),
            'Employee work schedule transferred successfully.'
        );
    }
}