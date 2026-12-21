<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('village_potentials', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('category', 120)->nullable();
            $table->string('title', 220)->nullable();
            $table->longText('description')->nullable();
            $table->string('source', 500)->nullable();
            $table->foreignId('media_id')->nullable()->constrained('media')->restrictOnDelete();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->enum('status', ['draft', 'pending_review', 'revision_required', 'published', 'archived'])->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'category']);
        });
        Schema::create('umkms', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('name', 220)->nullable();
            $table->text('products')->nullable();
            $table->string('contact', 180)->nullable();
            $table->boolean('contact_consent')->default(false);
            $table->string('source', 500)->nullable();
            $table->foreignId('media_id')->nullable()->constrained('media')->restrictOnDelete();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->enum('status', ['draft', 'pending_review', 'revision_required', 'published', 'archived'])->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'name']);
        });
        Schema::create('pages', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('title', 220)->nullable();
            $table->string('slug', 240)->nullable()->unique();
            $table->longText('body')->nullable();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->enum('status', ['draft', 'pending_review', 'revision_required', 'published', 'archived'])->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
        Schema::dropIfExists('umkms');
        Schema::dropIfExists('village_potentials');
    }
};
