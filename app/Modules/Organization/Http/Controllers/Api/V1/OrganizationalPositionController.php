<?php

namespace App\Modules\Organization\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Organization\Http\Requests\StoreOrganizationalPositionRequest;
use App\Modules\Organization\Http\Requests\UpdateOrganizationalPositionRequest;
use App\Modules\Organization\Http\Resources\OrganizationalPositionResource;
use App\Modules\Organization\Models\OrganizationalPosition;
use App\Modules\Organization\Services\OrganizationalPositionService;
use App\Support\Http\ApiResponse;
use Illuminate\Http\JsonResponse;

class OrganizationalPositionController extends Controller
{
    public function __construct(
        private readonly OrganizationalPositionService $organizationalPositionService
    ) {}

    public function index(): JsonResponse
    {
        $positions = $this->organizationalPositionService->paginate(
            request()->integer('per_page', 15)
        );

        return ApiResponse::success(
            OrganizationalPositionResource::collection($positions)->resolve(request()),
            'Organizational positions retrieved successfully.',
            200,
            [
                'pagination' => [
                    'current_page' => $positions->currentPage(),
                    'per_page' => $positions->perPage(),
                    'total' => $positions->total(),
                    'last_page' => $positions->lastPage(),
                ],
            ]
        );
    }

    public function store(
        StoreOrganizationalPositionRequest $request
    ): JsonResponse {
        $position = $this->organizationalPositionService->create(
            $request->validated()
        );

        return ApiResponse::success(
            (new OrganizationalPositionResource($position))->resolve($request),
            'Organizational position created successfully.',
            201
        );
    }

    public function show(
        OrganizationalPosition $organizationalPosition
    ): JsonResponse {
        $position = $this->organizationalPositionService->findOrFail(
            $organizationalPosition->id
        );

        return ApiResponse::success(
            (new OrganizationalPositionResource($position))->resolve(request()),
            'Organizational position retrieved successfully.'
        );
    }

    public function update(
        UpdateOrganizationalPositionRequest $request,
        OrganizationalPosition $organizationalPosition
    ): JsonResponse {
        $position = $this->organizationalPositionService->update(
            $organizationalPosition,
            $request->validated()
        );

        return ApiResponse::success(
            (new OrganizationalPositionResource($position))->resolve($request),
            'Organizational position updated successfully.'
        );
    }
}