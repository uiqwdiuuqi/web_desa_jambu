<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('announcements', 'slug')) {
            Schema::table('announcements', function (Blueprint $table): void {
                $table->string('slug', 240)->nullable();
            });
        }

        if (! Schema::hasIndex('announcements', ['slug'], 'unique')) {
            Schema::table('announcements', function (Blueprint $table): void {
                $table->unique('slug', 'announcements_slug_unique');
            });
        }

        if (! Schema::hasColumn('announcements', 'summary')) {
            Schema::table('announcements', function (Blueprint $table): void {
                $table->string('summary', 500)->nullable();
            });
        }

        if (! Schema::hasColumn('announcements', 'published_revision_id')) {
            Schema::table('announcements', function (Blueprint $table): void {
                $table->foreignId('published_revision_id')->nullable();
            });
        }

        if (! Schema::hasIndex('announcements', ['published_revision_id'], 'unique')) {
            Schema::table('announcements', function (Blueprint $table): void {
                $table->unique('published_revision_id', 'announcements_published_revision_unique');
            });
        }

        $hasPublishedRevisionForeignKey = collect(Schema::getForeignKeys('announcements'))
            ->contains(fn (array $foreignKey): bool => $foreignKey['columns'] === ['published_revision_id'] && $foreignKey['foreign_table'] === 'content_revisions');

        if (! $hasPublishedRevisionForeignKey) {
            Schema::table('announcements', function (Blueprint $table): void {
                $table->foreign('published_revision_id', 'announcements_published_revision_foreign')
                    ->references('id')->on('content_revisions')->restrictOnDelete();
            });
        }

        if (! Schema::hasIndex('announcements', ['status', 'published_at'])) {
            Schema::table('announcements', function (Blueprint $table): void {
                $table->index(['status', 'published_at'], 'ann_status_pub_at_idx');
            });
        }

        if (! Schema::hasTable('announcement_revision_media')) {
            Schema::create('announcement_revision_media', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->id();
                $table->foreignId('content_revision_id')->constrained('content_revisions')->restrictOnDelete();
                $table->foreignId('media_id')->constrained('media')->restrictOnDelete();
                $table->enum('kind', ['cover', 'attachment']);
                $table->string('label', 180)->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        $foreignKeys = collect(Schema::getForeignKeys('announcement_revision_media'));
        foreach ([
            'content_revision_id' => 'content_revisions',
            'media_id' => 'media',
        ] as $column => $tableName) {
            $exists = $foreignKeys->contains(fn (array $foreignKey): bool => $foreignKey['columns'] === [$column] && $foreignKey['foreign_table'] === $tableName);
            if (! $exists) {
                Schema::table('announcement_revision_media', function (Blueprint $table) use ($column, $tableName): void {
                    $table->foreign($column, 'ann_rev_media_'.$column.'_fk')
                        ->references('id')->on($tableName)->restrictOnDelete();
                });
            }
        }

        if (! Schema::hasIndex('announcement_revision_media', ['content_revision_id', 'media_id'], 'unique')) {
            Schema::table('announcement_revision_media', function (Blueprint $table): void {
                $table->unique(['content_revision_id', 'media_id'], 'ann_rev_media_revision_media_unique');
            });
        }

        if (! Schema::hasIndex('announcement_revision_media', ['content_revision_id', 'kind', 'sort_order'])) {
            Schema::table('announcement_revision_media', function (Blueprint $table): void {
                $table->index(['content_revision_id', 'kind', 'sort_order'], 'ann_rev_media_revision_kind_order_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('announcement_revision_media');

        if (Schema::hasColumn('announcements', 'published_revision_id')) {
            Schema::table('announcements', function (Blueprint $table): void {
                $table->dropForeign('announcements_published_revision_foreign');
                $table->dropUnique('announcements_published_revision_unique');
                $table->dropColumn('published_revision_id');
            });
        }

        if (Schema::hasColumn('announcements', 'slug')) {
            Schema::table('announcements', function (Blueprint $table): void {
                $table->dropUnique('announcements_slug_unique');
                $table->dropColumn(['slug', 'summary']);
            });
        }

        if (Schema::hasIndex('announcements', 'ann_status_pub_at_idx')) {
            Schema::table('announcements', function (Blueprint $table): void {
                $table->dropIndex('ann_status_pub_at_idx');
            });
        } elseif (Schema::hasIndex('announcements', 'announcements_status_published_at_index')) {
            Schema::table('announcements', function (Blueprint $table): void {
                $table->dropIndex('announcements_status_published_at_index');
            });
        }
    }
};
