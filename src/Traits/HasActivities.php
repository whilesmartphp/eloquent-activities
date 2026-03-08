<?php

namespace Whilesmart\Activities\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Whilesmart\Activities\Models\Activity;

trait HasActivities
{
    /**
     * Get all of the model's activities.
     */
    public function activities(): MorphMany
    {
        return $this->morphMany(Activity::class, 'subject');
    }

    /**
     * Get the last activity timestamp for the model.
     */
    public function getLastActivityAttribute(): ?string
    {
        return $this->activities()->latest('occurred_at')->value('occurred_at');
    }

    /**
     * Log an activity for this model.
     *
     * @param  string  $action  The action being performed
     * @param  Model|null  $subject  The subject of the activity (defaults to $this)
     * @param  Model|null  $context  The context in which the activity occurred
     * @param  string|null  $summary  Human-readable summary
     * @param  string|null  $description  Detailed description
     * @param  array  $properties  Additional properties
     * @param  array  $metadata  Additional metadata
     * @param  string  $source  Source of the activity (system, api, manual, etc.)
     * @return Activity
     */
    public function logActivity(
        string $action,
        ?Model $subject = null,
        ?Model $context = null,
        ?string $summary = null,
        ?string $description = null,
        array $properties = [],
        array $metadata = [],
        string $source = Activity::SOURCE_SYSTEM
    ): Activity {
        return Activity::create([
            'actor_type' => get_class($this),
            'actor_id' => $this->id,
            'action' => $action,
            'subject_type' => $subject ? get_class($subject) : null,
            'subject_id' => $subject?->id,
            'context_type' => $context ? get_class($context) : null,
            'context_id' => $context?->id,
            'source' => $source,
            'summary' => $summary,
            'description' => $description,
            'properties' => $properties,
            'metadata' => $metadata,
            'occurred_at' => now(),
        ]);
    }
}
