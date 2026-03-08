<?php

namespace Whilesmart\Activities\Traits;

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
}
