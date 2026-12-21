<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('slug', 40)->unique();
            $table->string('name', 100);
            $table->timestamps();
        });
        Schema::create('media', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('disk', 40);
            $table->string('path', 700);
            $table->string('original_name_safe', 255);
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('size_bytes');
            $table->foreignId('uploader_id')->constrained('users')->restrictOnDelete();
            $table->string('alt_text', 255)->nullable();
            $table->text('caption')->nullable();
            $table->enum('status', ['pending_review', 'approved', 'rejected', 'archived'])->default('pending_review')->index();
            $table->enum('visibility', ['private', 'public'])->default('private')->index();
            $table->string('source', 500)->nullable();
            $table->string('rights_note', 500)->nullable();
            $table->timestamps();
            $table->unique(['disk', 'path']);
            $table->index(['status', 'visibility']);
            $table->index('mime_type');
        });
        Schema::create('user_roles', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->primary(['user_id', 'role_id']);
            $table->index('assigned_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_roles');
        Schema::dropIfExists('media');
        Schema::dropIfExists('roles');
    }
};
