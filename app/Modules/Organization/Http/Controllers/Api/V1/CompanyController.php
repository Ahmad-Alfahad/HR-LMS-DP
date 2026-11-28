<?php

namespace App\Modules\Organization\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Organization\Http\Requests\StoreCompanyRequest;
use App\Modules\Organization\Http\Requests\UpdateCompanyRequest;
use App\Modules\Organization\Http\Resources\CompanyResource;
use App\Modules\Organization\Models\Company;
use App\Modules\Organization\Services\CompanyService;
use App\Support\Http\ApiResponse;
use Illuminate\Http\JsonResponse;

class CompanyController extends Controller
{
    public function __construct(
        private readonly CompanyService $companyService
    ) {}

    public function index(): JsonResponse
    {
        $companies = $this->companyService->paginate(
            request()->integer('per_page', 15)
        );

        return ApiResponse::success(
            CompanyResource::collection($companies)->resolve(request()),
            'Companies retrieved successfully.',
            200,
            [
                'pagination' => [
                    'current_page' => $companies->currentPage(),
                    'per_page' => $companies->perPage(),
                    'total' => $companies->total(),
                    'last_page' => $companies->lastPage(),
                ],
            ]
        );
    }

    public function store(StoreCompanyRequest $request): JsonResponse
    {
        $company = $this->companyService->create(
            $request->validated()
        );

        return ApiResponse::success(
            (new CompanyResource($company))->resolve($request),
            'Company created successfully.',
            201
        );
    }

    public function show(Company $company): JsonResponse
    {
        return ApiResponse::success(
            (new CompanyResource($company))->resolve(request()),
            'Company retrieved successfully.'
        );
    }

    public function update(
        UpdateCompanyRequest $request,
        Company $company
    ): JsonResponse {
        $company = $this->companyService->update(
            $company,
            $request->validated()
        );

        return ApiResponse::success(
            (new CompanyResource($company))->resolve($request),
            'Company updated successfully.'
        );
    }
}
