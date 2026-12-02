<?php

use App\Http\Controllers\Api\ActionItemController;
use App\Http\Controllers\Api\AuditEventController;
use App\Http\Controllers\Api\ChangeLogController;
use App\Http\Controllers\Api\ContextController;
use App\Http\Controllers\Api\ControlDataController;
use App\Http\Controllers\Api\ChangeRequestController;
use App\Http\Controllers\Api\MeetingController;
use App\Http\Controllers\Api\MomController;
use App\Http\Controllers\Api\ProjectIndicatorController;
use App\Http\Controllers\Api\RiskIssueController;
use Illuminate\Support\Facades\Route;

// Prefix /api/v1 is set in bootstrap/app.php. Keep this list in sync with openapi.yaml.

Route::middleware('auth:api')->group(function () {
    // Context (F-1 / D-1 mocks)
    Route::get('/me', [ContextController::class, 'me']);
    Route::get('/projects', [ContextController::class, 'projects']);

    // API-K05-01 Meetings: reference endpoint
    Route::get('/projects/{projectId}/meetings', [MeetingController::class, 'index']);
    Route::post('/projects/{projectId}/meetings', [MeetingController::class, 'store']);
    Route::get('/meetings/{meeting}', [MeetingController::class, 'show']);
    Route::patch('/meetings/{meeting}/status', [MeetingController::class, 'updateStatus']);

    // API-K05-02 MoM write and read
    Route::post('/meetings/{meeting}/mom', [MomController::class, 'store']);
    Route::get('/moms/{mom}', [MomController::class, 'show']);
    Route::put('/moms/{mom}', [MomController::class, 'update']);

    // API-K05-03 MoM review
    Route::patch('/moms/{mom}/status', [MomController::class, 'updateStatus']);

    // API-K05-04 Action items
    Route::get('/action-items', [ActionItemController::class, 'index']);
    Route::patch('/action-items/{actionItem}/status', [ActionItemController::class, 'updateStatus']);

    // API-K05-05 and API-K05-06 Change requests
    Route::post('/change-requests', [ChangeRequestController::class, 'store']);
    Route::patch('/change-requests/{changeRequest}/analysis', [ChangeRequestController::class, 'analyze']);
    Route::patch('/change-requests/{changeRequest}/decision', [ChangeRequestController::class, 'decide']);
    Route::get('/projects/{projectId}/change-log', [ChangeLogController::class, 'index']);

    // API-K05-07 Risks and issues
    Route::get('/projects/{projectId}/risk-issues', [RiskIssueController::class, 'index']);
    Route::post('/projects/{projectId}/risk-issues', [RiskIssueController::class, 'store']);
    Route::patch('/risk-issues/{riskIssue}', [RiskIssueController::class, 'update']);

    // API-K05-08 Project indicator (BL-12), read-only
    Route::get('/projects/{projectId}/indicator', [ProjectIndicatorController::class, 'show']);

    // API-K05-09 for D-3 (stub in slice 1)
    Route::get('/projects/{projectId}/control-data', [ControlDataController::class, 'show']);

    // Audit events (m9-be-05), read-only
    Route::get('/projects/{projectId}/audit-events', [AuditEventController::class, 'index']);
});
