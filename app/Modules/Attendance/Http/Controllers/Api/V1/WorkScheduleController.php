<?php

namespace App\Modules\Attendance\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Attendance\Http\Requests\StoreWorkScheduleRequest;
use App\Modules\Attendance\Http\Requests\UpdateWorkScheduleRequest;
use App\Modules\Attendance\Http\Resources\WorkScheduleResource;
use App\Modules\Attendance\Services\WorkScheduleService;
use App\Support\Http\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WorkScheduleController extends Controller
{
    public function __construct(
        protected WorkScheduleService $workScheduleService
    ) {}

    public function index(
        Request $request,
        int $company_id
    ): JsonResponse {
        $schedules = $this->workScheduleService->paginate(
            $company_id,
            (int) $request->input('per_page', 15)
        );

        return ApiResponse::success(
            WorkScheduleResource::collection($schedules)->resolve(),
            'Work schedules retrieved successfully.',
            200,
            [
                'current_page' => $schedules->currentPage(),
                'last_page' => $schedules->lastPage(),
                'per_page' => $schedules->perPage(),
                'total' => $schedules->total(),
            ]
        );
    }

    public function store(
        StoreWorkScheduleRequest $request,
        int $company_id
    ): JsonResponse {
        $schedule = $this->workScheduleService->create([
            ...$request->validated(),
            'company_id' => $company_id,
        ]);

        return ApiResponse::success(
            new WorkScheduleResource($schedule),
            'Work schedule created successfully.',
            201
        );
    }

    public function show(
        int $company_id,
        int $work_schedule
    ): JsonResponse {
        $schedule = $this->workScheduleService->findOrFail(
            $company_id,
            $work_schedule
        );

        return ApiResponse::success(
            new WorkScheduleResource($schedule),
            'Work schedule retrieved successfully.'
        );
    }

    public function update(
        UpdateWorkScheduleRequest $request,
        int $company_id,
        int $work_schedule
    ): JsonResponse {
        $schedule = $this->workScheduleService->update(
            $company_id,
            $work_schedule,
            $request->validated()
        );

        return ApiResponse::success(
            new WorkScheduleResource($schedule),
            'Work schedule updated successfully.'
        );
    }
}