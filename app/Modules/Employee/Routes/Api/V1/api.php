<?php

use App\Modules\Employee\Http\Controllers\Api\V1\EmployeeController;
use App\Modules\Employee\Http\Controllers\Api\V1\EmployeeAssignmentController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->middleware('auth:sanctum')
    ->group(function () {

        // Employee CRUD
        Route::apiResource('employees', EmployeeController::class)
            ->only(['index', 'store', 'show', 'update']);

        // Employee Assignments
        Route::post(
            '/employees/{employee}/assignments',
            [EmployeeAssignmentController::class, 'store']
        )->name('employees.assignments.store');

        Route::post(
            '/employees/{employee}/assignments/transfer',
            [EmployeeAssignmentController::class, 'transfer']
        )->name('employees.assignments.transfer');
    });