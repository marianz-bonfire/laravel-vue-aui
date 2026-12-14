<?php

namespace App\Http\Resources;

use App\Models\Issue;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Issue */
class IssueResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'key' => $this->code(),
            'number' => $this->number,
            'project_id' => $this->project_id,
            'project' => ProjectResource::make($this->whenLoaded('project')),
            'title' => $this->title,
            'description' => $this->description,
            'status_id' => $this->status_id,
            'status' => IssueStatusResource::make($this->whenLoaded('status')),
            'priority_id' => $this->priority_id,
            'priority' => IssuePriorityResource::make($this->whenLoaded('priority')),
            'assignee_id' => $this->assignee_id,
            'assignee' => PersonResource::make($this->whenLoaded('assignee')),
            'reporter_id' => $this->reporter_id,
            'reporter' => PersonResource::make($this->whenLoaded('reporter')),
            'labels' => $this->labels ?? [],
            'due_date' => $this->due_date?->format('Y-m-d'),
            'estimate' => $this->estimate,
            'watchers_count' => $this->whenCounted('watchers'),
            'watching' => $this->when(isset($this->watching), fn () => (bool) $this->watching),
            'comments_count' => $this->whenCounted('comments'),
            'comments' => CommentResource::collection($this->whenLoaded('comments')),
            'url' => route('issues.show', [$this->project, $this->number], absolute: false),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
