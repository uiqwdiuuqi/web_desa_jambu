<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('setting_key', 120)->unique();
            $table->json('value')->nullable();
            $table->foreignId('media_id')->nullable()->constrained('media')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
        Schema::create('activity_logs', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('action', 120);
            $table->string('subject_type', 120)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['actor_id', 'created_at']);
            $table->index(['action', 'created_at']);
            $table->index(['subject_type', 'subject_id']);
        });
        Schema::create('content_revisions', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('content_type', 80);
            $table->unsignedBigInteger('content_id');
            $table->unsignedInteger('revision_number');
            $table->json('snapshot');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->enum('status', ['draft', 'pending_review', 'revision_required', 'published', 'archived'])->default('draft');
            $table->foreignId('published_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['content_type', 'content_id', 'revision_number']);
            $table->index(['content_type', 'content_id', 'status']);
        });
        Schema::create('content_assignments', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('content_type', 80);
            $table->unsignedBigInteger('content_id');
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('assigned_to')->constrained('users')->restrictOnDelete();
            $table->enum('status', ['active', 'completed', 'cancelled'])->default('active');
            $table->timestamp('assigned_at');
            $table->timestamp('due_at')->nullable();
            $table->timestamps();
            $table->index(['content_type', 'content_id']);
            $table->index(['assigned_to', 'status']);
            $table->index(['assigned_by', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_assignments');
        Schema::dropIfExists('content_revisions');
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('settings');
    }
};
