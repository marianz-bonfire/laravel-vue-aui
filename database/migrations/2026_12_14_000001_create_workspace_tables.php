<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Workspace samples: a knowledge base (spaces → page tree) and an issue tracker (projects → issues),
 * sharing one comment table. Workflow values (statuses, priorities) are data with CRUD, not enums.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spaces', function (Blueprint $table) {
            $table->id();
            $table->string('key', 10)->unique();
            $table->string('name')->unique();
            $table->string('description')->nullable();
            $table->string('appearance', 20)->default('default'); // App\Enums\Appearance
            $table->timestamps();
        });

        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('space_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('pages')->cascadeOnDelete();
            $table->string('title');
            $table->longText('body')->nullable(); // Markdown
            $table->unsignedInteger('position')->default(0);
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('editor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('page_likes', function (Blueprint $table) {
            $table->foreignId('page_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->primary(['page_id', 'user_id']);
        });

        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('key', 10)->unique();
            $table->string('name')->unique();
            $table->string('description')->nullable();
            $table->string('appearance', 20)->default('default'); // App\Enums\Appearance
            $table->foreignId('lead_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('issue_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedSmallInteger('position')->default(0); // workflow order
            $table->string('appearance', 20)->default('default'); // App\Enums\Appearance
            $table->boolean('is_done')->default(false);           // counts as resolved
            $table->timestamps();
        });

        Schema::create('issue_priorities', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedSmallInteger('rank')->default(0); // higher = more urgent
            $table->string('icon', 40);                       // Font Awesome name, e.g. "arrow-up"
            $table->string('color', 7);                       // #rrggbb
            $table->timestamps();
        });

        Schema::create('issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number'); // per project: key "RN-8"
            $table->string('title');
            $table->longText('description')->nullable(); // Markdown
            $table->foreignId('status_id')->constrained('issue_statuses')->restrictOnDelete();
            $table->foreignId('priority_id')->nullable()->constrained('issue_priorities')->nullOnDelete();
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reporter_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('labels')->nullable();
            $table->date('due_date')->nullable();
            $table->unsignedSmallInteger('estimate')->nullable(); // story points
            $table->timestamps();
            $table->unique(['project_id', 'number']);
        });

        Schema::create('issue_watchers', function (Blueprint $table) {
            $table->foreignId('issue_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['issue_id', 'user_id']);
        });

        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->morphs('commentable'); // "page" | "issue" (morph map in AppServiceProvider)
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comments');
        Schema::dropIfExists('issue_watchers');
        Schema::dropIfExists('issues');
        Schema::dropIfExists('issue_priorities');
        Schema::dropIfExists('issue_statuses');
        Schema::dropIfExists('projects');
        Schema::dropIfExists('page_likes');
        Schema::dropIfExists('pages');
        Schema::dropIfExists('spaces');
    }
};
