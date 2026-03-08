<?php

namespace Whilesmart\Activities\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Activity extends Model
{
    use HasFactory;

    protected $fillable = [
        'actor_type',
        'actor_id',
        'action',
        'subject_type',
        'subject_id',
        'context_type',
        'context_id',
        'source',
        'source_id',
        'summary',
        'description',
        'properties',
        'metadata',
        'occurred_at',
    ];

    protected $casts = [
        'properties' => 'array',
        'metadata' => 'json',
        'occurred_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    const SOURCE_MANUAL = 'manual';

    const SOURCE_WEBHOOK = 'webhook';

    const SOURCE_API = 'api';

    const SOURCE_SYSTEM = 'system';

    const SOURCE_INTEGRATION = 'integration';

    /**
     * The entity that performed the activity (usually a user, but could be system, bot, etc.)
     */
    public function actor(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * The entity the activity was performed on (optional)
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * The context in which the activity occurred (workspace, project, organization, etc.)
     */
    public function context(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeForActor($query, $actorType, $actorId = null)
    {
        $query->where('actor_type', $actorType);

        if ($actorId) {
            $query->where('actor_id', $actorId);
        }

        return $query;
    }

    public function scopeForSubject($query, $subjectType, $subjectId = null)
    {
        $query->where('subject_type', $subjectType);

        if ($subjectId) {
            $query->where('subject_id', $subjectId);
        }

        return $query;
    }

    public function scopeInContext($query, $contextType, $contextId = null)
    {
        $query->where('context_type', $contextType);

        if ($contextId) {
            $query->where('context_id', $contextId);
        }

        return $query;
    }

    public function scopeByAction($query, $action)
    {
        return $query->where('action', $action);
    }

    public function scopeBySource($query, $source)
    {
        return $query->where('source', $source);
    }

    public function scopeInDateRange($query, $from = null, $to = null)
    {
        if ($from) {
            $query->where('occurred_at', '>=', $from);
        }

        if ($to) {
            $query->where('occurred_at', '<=', $to);
        }

        return $query;
    }

    public function getProperty(string $key, $default = null)
    {
        return data_get($this->properties, $key, $default);
    }

    public function setProperty(string $key, $value): void
    {
        $properties = $this->properties ?? [];
        data_set($properties, $key, $value);
        $this->properties = $properties;
    }

    public function getMetadata(?string $key = null, $default = null)
    {
        if ($key === null) {
            return $this->metadata;
        }

        return data_get($this->metadata, $key, $default);
    }

    public function setMetadata($keyOrArray, $value = null): void
    {
        if (is_array($keyOrArray)) {
            $this->metadata = $keyOrArray;
        } else {
            $metadata = $this->metadata ?? [];
            data_set($metadata, $keyOrArray, $value);
            $this->metadata = $metadata;
        }
    }

    public function isFromWebhook(): bool
    {
        return $this->source === self::SOURCE_WEBHOOK;
    }

    public function isManual(): bool
    {
        return $this->source === self::SOURCE_MANUAL;
    }

    public function isSystem(): bool
    {
        return $this->source === self::SOURCE_SYSTEM;
    }

    public function getSummary(): string
    {
        return $this->summary ?: $this->action;
    }
}
