<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Organization\Http\Controllers\Api\V1\CompanyController;
use App\Modules\Organization\Http\Controllers\Api\V1\OrganizationalUnitController;
use App\Modules\Organization\Http\Controllers\Api\V1\OrganizationalPositionController;

Route::prefix('v1')
    ->middleware('auth:sanctum')
    ->group(function () {
        Route::apiResource('companies', CompanyController::class)
            ->except(['destroy']);

        Route::apiResource('organizational-units', OrganizationalUnitController::class)
            ->except(['destroy']);

        Route::apiResource('organizational-positions' , OrganizationalPositionController::class)
             ->except(['destroy']);
    });
