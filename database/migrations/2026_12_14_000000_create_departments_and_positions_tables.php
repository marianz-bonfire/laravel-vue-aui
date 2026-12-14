<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name')->unique();
            $table->string('description')->nullable();
            $table->string('appearance', 20)->default('default'); // App\Enums\Appearance
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Seniority levels are data (CRUD), not a hardcoded list.
        Schema::create('levels', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedSmallInteger('rank')->default(0); // sort order, low = junior
            $table->string('appearance', 20)->default('default'); // App\Enums\Appearance
            $table->timestamps();
        });

        Schema::create('positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->foreignId('level_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('positions');
        Schema::dropIfExists('levels');
        Schema::dropIfExists('departments');
    }
};
