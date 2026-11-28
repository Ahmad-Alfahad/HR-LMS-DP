<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Attendance\Http\Controllers\Api\V1\WorkScheduleController;
use App\Modules\Attendance\Http\Controllers\Api\V1\EmployeeWorkScheduleController;

Route::prefix('v1')
    ->middleware('auth:sanctum')
    ->group(function () {

        Route::prefix('companies/{company_id}/work-schedules')
            ->controller(WorkScheduleController::class)
            ->group(function () {

                Route::get('/', 'index');

                Route::post('/', 'store');

                Route::get('/{work_schedule}', 'show');

                Route::put('/{work_schedule}', 'update');

                Route::patch('/{work_schedule}', 'update');
            });

        Route::prefix('companies/{company_id}/employees/{employee}')
            ->controller(EmployeeWorkScheduleController::class)
            ->group(function () {
                Route::post('/work-schedule', 'assign');
                Route::post('/work-schedule/transfer', 'transfer');
            });
    });
