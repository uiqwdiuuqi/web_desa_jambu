<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('village_profiles', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->enum('profile_key', ['main'])->default('main')->unique();
            $table->string('village_name', 160)->nullable();
            $table->text('history')->nullable();
            $table->text('vision')->nullable();
            $table->text('mission')->nullable();
            $table->text('geography')->nullable();
            $table->text('demography')->nullable();
            $table->string('source', 500)->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('cover_media_id')->nullable()->constrained('media')->restrictOnDelete();
            $table->enum('status', ['draft', 'pending_review', 'revision_required', 'published', 'archived'])->default('draft')->index();
            $table->timestamps();
        });
        Schema::create('village_officials', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('village_profile_id')->constrained('village_profiles')->restrictOnDelete();
            $table->string('name', 160)->nullable();
            $table->string('title', 160)->nullable();
            $table->string('unit', 160)->nullable();
            $table->date('term_started_at')->nullable();
            $table->date('term_ended_at')->nullable();
            $table->foreignId('photo_media_id')->nullable()->constrained('media')->restrictOnDelete();
            $table->string('source', 500)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->enum('status', ['draft', 'pending_review', 'revision_required', 'published', 'archived'])->default('draft')->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['village_profile_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('village_officials');
        Schema::dropIfExists('village_profiles');
    }
};
