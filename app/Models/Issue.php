<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\DB;

#[Fillable([
    'project_id', 'number', 'title', 'description', 'status_id', 'priority_id',
    'assignee_id', 'reporter_id', 'labels', 'due_date', 'estimate',
])]
class Issue extends Model
{
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'labels' => 'array',
            'due_date' => 'date:Y-m-d',
            'estimate' => 'integer',
        ];
    }

    /** "RN-8": the project key plus the per-project number. */
    public function code(): string
    {
        return "{$this->project->key}-{$this->number}";
    }

    /** Create an issue with the next number of its project (serialised so two creates never collide). */
    public static function createNumbered(array $attributes): self
    {
        return DB::transaction(function () use ($attributes) {
            $next = (int) self::where('project_id', $attributes['project_id'])->lockForUpdate()->max('number') + 1;

            return self::create([...$attributes, 'number' => $next]);
        });
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(IssueStatus::class, 'status_id');
    }

    public function priority(): BelongsTo
    {
        return $this->belongsTo(IssuePriority::class, 'priority_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function watchers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'issue_watchers');
    }

    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable')->oldest();
    }
}
