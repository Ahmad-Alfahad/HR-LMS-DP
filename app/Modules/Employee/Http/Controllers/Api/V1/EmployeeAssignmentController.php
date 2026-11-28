<?php

namespace App\Modules\Employee\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Employee\Models\Employee;
use App\Modules\Employee\Http\Requests\StoreEmployeeAssignmentRequest;
use App\Modules\Employee\Http\Resources\EmployeeAssignmentResource;
use App\Modules\Employee\Services\EmployeeAssignmentService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Carbon\Carbon;

class EmployeeAssignmentController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly EmployeeAssignmentService $assignmentService) {}

    public function index() {}
    public function store(StoreEmployeeAssignmentRequest $request, Employee $employee): JsonResponse
    {
        // $this->authorize('create', [
        //     EmployeeAssignment::class,
        //     $employee,
        // ]);

        $data = $request->validated();

        $assignment = $this->assignmentService->assign(
            employee: $employee,
            organizationalUnitId: $data['organizational_unit_id'],
            organizationalPositionId: $data['organizational_position_id'] ?? null,
            startDate: Carbon::createFromFormat('!Y-m-d', $data['start_date']),
        );
        $assignment->load([
            'employee',
            'organizationalUnit',
            'organizationalPosition',
        ]);

        return (new EmployeeAssignmentResource($assignment))
            ->response()
            ->setStatusCode(201);
    }

    public function  transfer(
        StoreEmployeeAssignmentRequest $request,
        Employee $employee,
    ): JsonResponse {
        // $this->authorize('transfer', [
        //     EmployeeAssignment::class,
        //     $employee,
        // ]);

        $data = $request->validated();

        $assignment = $this->assignmentService->transfer(
            employee: $employee,
            organizationalUnitId: $data['organizational_unit_id'],
            organizationalPositionId: $data['organizational_position_id'] ?? null,
            startDate: Carbon::createFromFormat('!Y-m-d', $data['start_date']),
        );

        $assignment->load([
            'employee',
            'organizationalUnit',
            'organizationalPosition',
        ]);

        return (new EmployeeAssignmentResource($assignment))
            ->response()
            ->setStatusCode(201);
    }
}
