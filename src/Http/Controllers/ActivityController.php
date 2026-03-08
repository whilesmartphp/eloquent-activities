<?php

namespace Whilesmart\Activities\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Validator;
use Whilesmart\Activities\Models\Activity;

class ActivityController extends Controller
{
    public function index(Request $request, ?string $workspaceId = null): JsonResponse
    {
        $query = Activity::query();

        // Apply workspace scoping if enabled
        if ($workspaceId && config('activities.workspace_scoped', true)) {
            $query->where('context_type', 'Whilesmart\\Workspaces\\Models\\Workspace')
                ->where('context_id', $workspaceId);

            // Check workspace access if workspace package is available
            if (class_exists('Whilesmart\\Workspaces\\Models\\Workspace')) {
                if (! auth()->user()->hasRole('workspace-member', 'Whilesmart\\Workspaces\\Models\\Workspace', $workspaceId) &&
                    ! auth()->user()->hasRole('workspace-owner', 'Whilesmart\\Workspaces\\Models\\Workspace', $workspaceId) &&
                    ! auth()->user()->hasRole('workspace-admin', 'Whilesmart\\Workspaces\\Models\\Workspace', $workspaceId)) {
                    return response()->json(['error' => 'Unauthorized'], 403);
                }
            }
        }

        // Apply filters from query parameters
        if ($request->has('projectId')) {
            $query->where('subject_type', 'Whilesmart\\Projects\\Models\\Project')
                ->where('subject_id', $request->projectId);
        }

        if ($request->has('memberId')) {
            $query->where('actor_type', config('activities.user_model', 'App\\Models\\User'))
                ->where('actor_id', $request->memberId);
        }

        if ($request->has('from')) {
            $query->where('occurred_at', '>=', $request->from);
        }

        if ($request->has('to')) {
            $query->where('occurred_at', '<=', $request->to);
        }

        $activities = $query->latest('occurred_at')->get()->map(function ($activity) {
            return [
                'id' => $activity->id,
                'actor_type' => $activity->actor_type,
                'actor_id' => $activity->actor_id,
                'action' => $activity->action,
                'subject_type' => $activity->subject_type,
                'subject_id' => $activity->subject_id,
                'context_type' => $activity->context_type,
                'context_id' => $activity->context_id,
                'source' => $activity->source,
                'summary' => $activity->summary,
                'description' => $activity->description,
                'occurred_at' => $activity->occurred_at,
                'projectId' => $activity->subject_type === 'Whilesmart\\Projects\\Models\\Project' ? $activity->subject_id : null,
                'memberId' => $activity->actor_id,
                'startTime' => $activity->occurred_at,
                'endTime' => $activity->getProperty('end_time'),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $activities,
        ]);
    }

    public function store(Request $request, ?string $workspaceId = null): JsonResponse
    {
        if (! config('activities.allow_manual_creation', true)) {
            return response()->json(['error' => 'Manual activity creation is disabled'], 403);
        }

        $validator = Validator::make($request->all(), [
            'projectId' => 'nullable|exists:projects,id',
            'startTime' => 'required|date',
            'summary' => 'required|string|max:255',
            'description' => 'required|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'The given data was invalid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        if ($workspaceId && config('activities.workspace_scoped', true)) {
            // Check workspace access if workspace package is available
            if (class_exists('Whilesmart\\Workspaces\\Models\\Workspace')) {
                if (! auth()->user()->hasRole('workspace-member', 'Whilesmart\\Workspaces\\Models\\Workspace', $workspaceId) &&
                    ! auth()->user()->hasRole('workspace-owner', 'Whilesmart\\Workspaces\\Models\\Workspace', $workspaceId) &&
                    ! auth()->user()->hasRole('workspace-admin', 'Whilesmart\\Workspaces\\Models\\Workspace', $workspaceId)) {
                    return response()->json(['error' => 'Unauthorized'], 403);
                }
            }
        }

        $activityData = [
            'actor_type' => config('activities.user_model', 'App\\Models\\User'),
            'actor_id' => auth()->id(),
            'action' => 'manual_activity',
            'summary' => $request->summary,
            'description' => $request->description,
            'source' => Activity::SOURCE_MANUAL,
            'occurred_at' => $request->startTime,
        ];

        if ($request->projectId) {
            $activityData['subject_type'] = 'Whilesmart\\Projects\\Models\\Project';
            $activityData['subject_id'] = $request->projectId;
        }

        if ($workspaceId && config('activities.workspace_scoped', true)) {
            $activityData['context_type'] = 'Whilesmart\\Workspaces\\Models\\Workspace';
            $activityData['context_id'] = $workspaceId;
        }

        $activity = Activity::create($activityData);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $activity->id,
                'actor_type' => $activity->actor_type,
                'actor_id' => $activity->actor_id,
                'action' => $activity->action,
                'subject_type' => $activity->subject_type,
                'subject_id' => $activity->subject_id,
                'context_type' => $activity->context_type,
                'context_id' => $activity->context_id,
                'source' => $activity->source,
                'summary' => $activity->summary,
                'description' => $activity->description,
                'occurred_at' => $activity->occurred_at,
                'projectId' => $activity->subject_id,
                'memberId' => $activity->actor_id,
                'startTime' => $activity->occurred_at,
                'endTime' => null,
            ],
        ], 201);
    }
}
