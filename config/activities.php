<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Model Configuration
    |--------------------------------------------------------------------------
    */
    'user_model' => env('ACTIVITIES_USER_MODEL', 'App\\Models\\User'),
    'workspace_model' => env('ACTIVITIES_WORKSPACE_MODEL', 'App\\Models\\Workspace'),
    'project_model' => env('ACTIVITIES_PROJECT_MODEL', 'App\\Models\\Project'),

    /*
    |--------------------------------------------------------------------------
    | Route Configuration
    |--------------------------------------------------------------------------
    */
    'register_routes' => env('ACTIVITIES_REGISTER_ROUTES', true),
    'route_prefix' => env('ACTIVITIES_ROUTE_PREFIX', ''),
    'route_middleware' => ['auth:sanctum'],

    /*
    |--------------------------------------------------------------------------
    | Feature Flags
    |--------------------------------------------------------------------------
    */
    'workspace_scoped' => env('ACTIVITIES_WORKSPACE_SCOPED', true),
    'project_scoped' => env('ACTIVITIES_PROJECT_SCOPED', true),
    'allow_manual_creation' => env('ACTIVITIES_ALLOW_MANUAL', true),
    'allow_webhook_creation' => env('ACTIVITIES_ALLOW_WEBHOOK', true),
];
