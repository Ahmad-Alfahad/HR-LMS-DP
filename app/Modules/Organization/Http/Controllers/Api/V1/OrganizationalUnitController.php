<?php

namespace App\Modules\Organization\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Organization\Http\Requests\StoreOrganizationalUnitRequest;
use App\Modules\Organization\Http\Requests\UpdateOrganizationalUnitRequest;
use App\Modules\Organization\Http\Resources\OrganizationalUnitResource;
use App\Modules\Organization\Models\OrganizationalUnit;
use App\Modules\Organization\Services\OrganizationalUnitService;
use App\Support\Http\ApiResponse;
use Illuminate\Http\JsonResponse;

class OrganizationalUnitController extends Controller
{
    public function __construct(
        private readonly OrganizationalUnitService $organizationalUnitService
    ) {}

    public function index(): JsonResponse
    {
        $units = $this->organizationalUnitService->paginate(
            request()->integer('per_page', 15)
        );

        return ApiResponse::success(
            OrganizationalUnitResource::collection($units)->resolve(request()),
            'Organizational units retrieved successfully.',
            200,
            [
                'pagination' => [
                    'current_page' => $units->currentPage(),
                    'per_page' => $units->perPage(),
                    'total' => $units->total(),
                    'last_page' => $units->lastPage(),
                ],
            ]
        );
    }

    public function store(
        StoreOrganizationalUnitRequest $request
    ): JsonResponse {
        $unit = $this->organizationalUnitService->create(
            $request->validated()
        );

        return ApiResponse::success(
            (new OrganizationalUnitResource($unit))->resolve($request),
            'Organizational unit created successfully.',
            201
        );
    }

    public function show(
        OrganizationalUnit $organizationalUnit
    ): JsonResponse {
        $unit = $this->organizationalUnitService->findOrFail(
            $organizationalUnit->id
        );

        return ApiResponse::success(
            (new OrganizationalUnitResource($unit))->resolve(request()),
            'Organizational unit retrieved successfully.'
        );
    }

    public function update(
        UpdateOrganizationalUnitRequest $request,
        OrganizationalUnit $organizationalUnit
    ): JsonResponse {
        $unit = $this->organizationalUnitService->update(
            $organizationalUnit,
            $request->validated()
        );

        return ApiResponse::success(
            (new OrganizationalUnitResource($unit))->resolve($request),
            'Organizational unit updated successfully.'
        );
    }
}