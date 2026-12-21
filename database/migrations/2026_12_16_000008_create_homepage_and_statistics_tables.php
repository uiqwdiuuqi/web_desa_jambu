<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('homepage_sections', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->enum('section_key', ['hero', 'village_greeting', 'village_profile', 'statistics', 'services', 'news', 'announcements', 'agendas', 'potentials', 'gallery', 'contact'])->unique();
            $table->foreignId('published_revision_id')->nullable()->unique()->constrained('content_revisions')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
        Schema::create('homepage_revision_media', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('content_revision_id')->constrained('content_revisions')->restrictOnDelete();
            $table->foreignId('media_id')->constrained('media')->restrictOnDelete();
            $table->string('usage_key', 80);
            $table->timestamps();
            $table->unique(['content_revision_id', 'usage_key']);
            $table->index('media_id');
        });
        Schema::create('village_statistics', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('label', 180);
            $table->decimal('value', 18, 2)->nullable();
            $table->string('unit', 80)->nullable();
            $table->string('source', 500)->nullable();
            $table->date('as_of_date')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->enum('status', ['draft', 'pending_review', 'revision_required', 'published', 'archived'])->default('draft');
            $table->timestamps();
            $table->index(['status', 'as_of_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('village_statistics');
        Schema::dropIfExists('homepage_revision_media');
        Schema::dropIfExists('homepage_sections');
    }
};
