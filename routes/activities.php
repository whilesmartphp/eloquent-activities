<?php

use Illuminate\Support\Facades\Route;
use Whilesmart\Activities\Http\Controllers\ActivityController;

/*
|--------------------------------------------------------------------------
| Activities API Routes
|--------------------------------------------------------------------------
|
| Here are the API routes for activity tracking. These routes are
| automatically registered by the ActivitiesServiceProvider.
|
*/

// Activity Management (workspace-scoped if enabled)
Route::get('/workspaces/{workspaceId}/activities', [ActivityController::class, 'index']);
Route::post('/workspaces/{workspaceId}/activities', [ActivityController::class, 'store']);

// Activity Management (standalone routes if workspace not required)
Route::get('/activities', [ActivityController::class, 'index']);
Route::post('/activities', [ActivityController::class, 'store']);
