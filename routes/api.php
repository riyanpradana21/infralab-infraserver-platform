<?php

use App\Http\Controllers\Api\SimulationApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:60,1')->group(function () {
    Route::get('/health', [SimulationApiController::class, 'health']);
    Route::get('/dashboard/summary', [SimulationApiController::class, 'dashboardSummary'])->middleware('auth');

    Route::middleware('auth')->group(function () {
        Route::post('/servers/{server}/action', [SimulationApiController::class, 'physicalServerAction']);
        Route::get('/proxmox/nodes', [SimulationApiController::class, 'proxmoxNodes']);
        Route::post('/proxmox/vms/{vm}/action', [SimulationApiController::class, 'proxmoxVmAction']);
        Route::post('/olt/onus/{onu}/action', [SimulationApiController::class, 'oltOnuAction']);
    });
});
