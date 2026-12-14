<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Issue;
use App\Models\IssueStatus;
use App\Models\Page;
use App\Models\Project;
use App\Models\Space;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Knowledge base, issue tracker, comments and the admin entities behind them. */
class WorkspaceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::where('username', 'admin')->firstOrFail();
        $this->actingAs($this->admin);
    }

    public function test_lookups_include_workspace_options(): void
    {
        $this->getJson('/api/lookups')->assertOk()
            ->assertJsonCount(Space::count(), 'spaces')
            ->assertJsonCount(Project::count(), 'projects')
            ->assertJsonCount(IssueStatus::count(), 'issue_statuses')
            ->assertJsonStructure(['issue_priorities' => [['value', 'label', 'icon', 'color']], 'labels', 'projects' => [['key', 'url']]]);
    }

    public function test_space_crud_creates_a_home_page_and_cleans_up(): void
    {
        $space = $this->postJson('/api/spaces', ['key' => 'qa', 'name' => 'Quality', 'appearance' => 'success'])
            ->assertCreated()->assertJsonPath('key', 'QA')->assertJsonPath('pages_count', 1)->json();

        $this->postJson('/api/spaces', ['key' => 'Q A', 'name' => 'Quality', 'appearance' => 'nope'])
            ->assertJsonValidationErrors(['key', 'name', 'appearance']);

        // The space opens on its Overview page.
        $this->get('/spaces/QA')->assertRedirect();
        $this->getJson('/api/spaces/QA/tree')->assertJsonPath('0.title', 'Overview');

        $page = Page::where('space_id', $space['id'])->firstOrFail();
        $page->comments()->create(['user_id' => $this->admin->id, 'body' => 'Hi']);

        $this->deleteJson("/api/spaces/{$space['id']}")->assertNoContent();
        $this->assertModelMissing($page);
        $this->assertSame(0, Comment::where('commentable_type', 'page')->where('commentable_id', $page->id)->count());
    }

    public function test_pages_nest_move_and_delete_their_subtree(): void
    {
        $space = Space::where('key', 'DOCS')->firstOrFail();

        $parent = $this->postJson('/api/pages', ['space_id' => $space->id, 'title' => 'Parent', 'body' => '# Hello'])
            ->assertCreated()->assertJsonPath('author.id', $this->admin->id)->json();
        $child = $this->postJson('/api/pages', ['space_id' => $space->id, 'parent_id' => $parent['id'], 'title' => 'Child'])->json();

        // A parent must be in the same space, and a page cannot move under its own subtree.
        $other = Page::where('space_id', '!=', $space->id)->firstOrFail();
        $this->postJson('/api/pages', ['space_id' => $space->id, 'parent_id' => $other->id, 'title' => 'X'])->assertJsonValidationErrors('parent_id');
        $this->patchJson("/api/pages/{$parent['id']}", ['parent_id' => $child['id']])->assertJsonValidationErrors('parent_id');
        $this->patchJson("/api/pages/{$parent['id']}", ['space_id' => $other->space_id])->assertJsonValidationErrors('space_id');

        $this->patchJson("/api/pages/{$parent['id']}", ['title' => 'Renamed'])->assertOk()->assertJsonPath('title', 'Renamed');

        $this->deleteJson("/api/pages/{$parent['id']}")->assertOk()->assertJsonPath('redirect', "/spaces/{$space->key}");
        $this->assertDatabaseMissing('pages', ['id' => $child['id']]);
    }

    public function test_page_likes_toggle(): void
    {
        $page = Page::firstOrFail();
        $page->likes()->detach();

        $this->postJson("/api/pages/{$page->id}/like")->assertJson(['liked' => true, 'likes_count' => 1]);
        $this->postJson("/api/pages/{$page->id}/like")->assertJson(['liked' => true, 'likes_count' => 1]); // idempotent
        $this->deleteJson("/api/pages/{$page->id}/like")->assertJson(['liked' => false, 'likes_count' => 0]);
    }

    public function test_comments_are_polymorphic_and_owned(): void
    {
        $issue = Issue::firstOrFail();

        $comment = $this->postJson('/api/comments', ['commentable_type' => 'issue', 'commentable_id' => $issue->id, 'body' => 'First!'])
            ->assertCreated()->assertJsonPath('can_edit', true)->assertJsonPath('user.id', $this->admin->id)->json();

        $this->postJson('/api/comments', ['commentable_type' => 'user', 'commentable_id' => 1, 'body' => 'x'])->assertJsonValidationErrors('commentable_type');
        $this->postJson('/api/comments', ['commentable_type' => 'page', 'commentable_id' => 99999, 'body' => 'x'])->assertJsonValidationErrors('commentable_id');

        $this->patchJson("/api/comments/{$comment['id']}", ['body' => 'Edited'])->assertOk()->assertJsonPath('body', 'Edited');

        // Someone else's comment cannot be changed.
        $foreign = Comment::where('user_id', '!=', $this->admin->id)->firstOrFail();
        $this->patchJson("/api/comments/{$foreign->id}", ['body' => 'Hijack'])->assertForbidden();
        $this->deleteJson("/api/comments/{$foreign->id}")->assertForbidden();

        $this->deleteJson("/api/comments/{$comment['id']}")->assertNoContent();
    }

    public function test_issues_are_numbered_per_project_filtered_and_patched_field_by_field(): void
    {
        $project = Project::where('key', 'PF')->firstOrFail();
        $next = Issue::where('project_id', $project->id)->max('number') + 1;
        $first = IssueStatus::orderBy('position')->firstOrFail();

        $issue = $this->postJson('/api/issues', ['project_id' => $project->id, 'title' => 'New bug', 'labels' => ['bug']])
            ->assertCreated()
            ->assertJsonPath('key', "PF-{$next}")
            ->assertJsonPath('status.id', $first->id)       // default: first workflow step
            ->assertJsonPath('reporter.id', $this->admin->id)
            ->assertJsonPath('watching', true)
            ->json();

        $this->postJson('/api/issues', ['project_id' => $project->id, 'title' => 'Bad', 'labels' => ['two words']])
            ->assertJsonValidationErrors('labels.0');

        // Partial updates: one field at a time.
        $this->patchJson("/api/issues/{$issue['id']}", ['assignee_id' => $this->admin->id])->assertJsonPath('assignee.id', $this->admin->id)->assertJsonPath('title', 'New bug');
        $this->patchJson("/api/issues/{$issue['id']}", ['project_id' => 999])->assertJsonValidationErrors('project_id');

        $mine = $this->getJson("/api/issues?project_id={$project->id}&assignee_id[]=me")->assertOk()->json();
        $this->assertContains($issue['id'], array_column($mine, 'id'));
        $this->getJson("/api/issues?project_id={$project->id}&search=PF-{$next}")->assertJsonCount(1)->assertJsonPath('0.id', $issue['id']);
        $this->getJson("/api/issues?project_id={$project->id}&label=bug")->assertOk();

        $this->deleteJson("/api/issues/{$issue['id']}/watch")->assertJsonPath('watching', false);
        $this->get("/projects/PF/issues/{$next}")->assertOk()->assertSee('issue-detail', false);

        $this->deleteJson("/api/issues/{$issue['id']}")->assertOk()->assertJsonPath('redirect', '/projects/PF');
    }

    public function test_statuses_in_use_cannot_be_deleted_and_priorities_can(): void
    {
        $used = IssueStatus::has('issues')->firstOrFail();
        $this->deleteJson("/api/issue-statuses/{$used->id}")->assertUnprocessable();

        $status = $this->postJson('/api/issue-statuses', ['name' => 'Blocked', 'position' => 15, 'appearance' => 'danger', 'is_done' => false])
            ->assertCreated()->json();
        $this->deleteJson("/api/issue-statuses/{$status['id']}")->assertNoContent();

        $this->postJson('/api/issue-priorities', ['name' => 'Bad', 'rank' => 1, 'icon' => '<b>', 'color' => 'red'])
            ->assertJsonValidationErrors(['icon', 'color']);

        $priority = Issue::whereNotNull('priority_id')->firstOrFail()->priority;
        $this->deleteJson("/api/issue-priorities/{$priority->id}")->assertNoContent();
        $this->assertSame(0, Issue::where('priority_id', $priority->id)->count());
    }

    public function test_project_crud_keeps_keys_unique_and_reports_open_issues(): void
    {
        $this->postJson('/api/projects', ['key' => 'PF', 'name' => 'Duplicate', 'appearance' => 'primary'])->assertJsonValidationErrors('key');

        $project = $this->postJson('/api/projects', ['key' => 'NEW', 'name' => 'New project', 'appearance' => 'help', 'lead_id' => $this->admin->id])
            ->assertCreated()->assertJsonPath('lead.id', $this->admin->id)->assertJsonPath('issues_count', 0)->json();

        $index = collect($this->getJson('/api/projects')->json())->keyBy('key');
        $pf = Project::where('key', 'PF')->firstOrFail();
        $open = $pf->issues()->whereHas('status', fn ($q) => $q->where('is_done', false))->count();
        $this->assertSame($open, $index['PF']['open_issues_count']);

        $this->deleteJson("/api/projects/{$project['id']}")->assertNoContent();
    }

    public function test_admin_settings_publish_the_admin_navigation(): void
    {
        $this->get('/admin/priorities')->assertOk()
            ->assertSee('section="priorities"', false)
            ->assertSee('"records":"projects"', false);
    }
}
