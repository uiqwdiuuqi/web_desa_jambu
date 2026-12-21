<?php

namespace Tests\Feature;

use App\Enums\PublicationStatus;
use App\Models\ContentRevision;
use App\Models\Gallery;
use App\Models\HomepageSection;
use App\Models\Media;
use App\Models\User;
use App\Services\GalleryWorkflowService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\TestCase;

class GalleryDraftStorageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
        ]);
        DB::purge('sqlite');
        Artisan::call('migrate', ['--database' => 'sqlite', '--force' => true]);
    }

    public function test_draft_saves_ordered_photo_references_in_a_revision(): void
    {
        $author = User::factory()->create();
        $first = $this->media($author);
        $second = $this->media($author);

        $gallery = app(GalleryWorkflowService::class)->createDraft($author, [
            'title' => 'Galeri uji',
            'items' => [
                ['media_id' => $second->id, 'sort_order' => 5, 'caption' => 'Kedua'],
                ['media_id' => $first->id, 'sort_order' => 1, 'alt_text' => 'Foto pertama'],
            ],
        ]);

        $revision = $gallery->revisions()->firstOrFail();
        self::assertSame(PublicationStatus::Draft, $revision->status);
        self::assertSame([$first->id, $second->id], array_column($revision->snapshot['items'], 'media_id'));
        self::assertSame([0, 1], array_column($revision->snapshot['items'], 'sort_order'));
        self::assertSame('Foto pertama', $revision->snapshot['items'][0]['alt_text']);
    }

    public function test_editing_published_gallery_keeps_parent_information_unchanged(): void
    {
        $author = User::factory()->create();
        $service = app(GalleryWorkflowService::class);
        $gallery = $service->createDraft($author, ['title' => 'Versi lama', 'items' => []]);
        $published = $gallery->revisions()->firstOrFail();
        $published->status = PublicationStatus::Published;
        $published->published_by = $author->id;
        $published->published_at = now();
        $published->save();
        $gallery->status = PublicationStatus::Published;
        $gallery->published_at = now();
        $gallery->save();

        $draft = $service->saveDraft($author, $gallery, ['title' => 'Versi baru', 'items' => []]);

        self::assertSame('Versi lama', $gallery->fresh()->title);
        self::assertSame('Versi lama', $published->fresh()->snapshot['title']);
        self::assertSame('Versi baru', $draft->snapshot['title']);
        self::assertSame(PublicationStatus::Draft, $draft->status);
        self::assertSame(2, $draft->revision_number);
    }

    public function test_missing_media_does_not_create_a_gallery(): void
    {
        $author = User::factory()->create();

        try {
            app(GalleryWorkflowService::class)->createDraft($author, [
                'title' => 'Galeri uji',
                'items' => [['media_id' => 999999]],
            ]);
            self::fail('ID media yang tidak tersedia harus ditolak.');
        } catch (InvalidArgumentException) {
            self::assertSame(0, Gallery::query()->count());
        }
    }

    public function test_review_publication_and_reopening_keep_revision_history(): void
    {
        $author = User::factory()->create();
        $media = $this->media($author);
        $service = app(GalleryWorkflowService::class);
        $gallery = $service->createDraft($author, [
            'title' => 'Versi pertama',
            'items' => [['media_id' => $media->id, 'caption' => 'Foto uji']],
        ]);

        $pending = $service->submitForReview($author, $gallery);
        self::assertSame(PublicationStatus::PendingReview, $pending->status);

        $revision = $service->requestRevision($author, $gallery);
        self::assertSame(PublicationStatus::RevisionRequired, $revision->status);

        $service->saveDraft($author, $gallery, [
            'title' => 'Versi diperbaiki',
            'items' => [['media_id' => $media->id, 'alt_text' => 'Foto pertama']],
        ]);
        $service->submitForReview($author, $gallery);
        $published = $service->publish($author, $gallery);

        self::assertSame(PublicationStatus::Published, $published->status);
        self::assertSame($media->id, $gallery->items()->firstOrFail()->media_id);
        self::assertSame('Foto pertama', $gallery->items()->firstOrFail()->alt_text);

        $service->archive($author, $gallery);
        self::assertSame(PublicationStatus::Archived, $gallery->fresh()->status);
        self::assertSame(PublicationStatus::Archived, $published->fresh()->status);

        $reopened = $service->reopen($author, $gallery);
        self::assertSame(PublicationStatus::Draft, $reopened->status);
        self::assertSame('Versi diperbaiki', $reopened->snapshot['title']);
        self::assertNotNull($media->fresh());
        foreach (['gallery.created', 'gallery.photos_added', 'gallery.revision_requested', 'gallery.published', 'gallery.archived', 'gallery.reopened_as_draft'] as $action) {
            $this->assertDatabaseHas('activity_logs', ['subject_type' => 'gallery', 'subject_id' => $gallery->id, 'action' => $action]);
        }
        $this->assertDatabaseCount('activity_logs', 9);
    }

    public function test_publishing_a_new_revision_replaces_only_gallery_relationships(): void
    {
        $author = User::factory()->create();
        $first = $this->media($author);
        $second = $this->media($author);
        $service = app(GalleryWorkflowService::class);
        $gallery = $service->createDraft($author, [
            'title' => 'Versi pertama',
            'items' => [['media_id' => $first->id]],
        ]);
        $old = $service->publish($author, $gallery);

        $service->saveDraft($author, $gallery, [
            'title' => 'Versi kedua',
            'items' => [['media_id' => $second->id]],
        ]);
        self::assertSame($first->id, $gallery->items()->firstOrFail()->media_id);
        self::assertSame('Versi pertama', $gallery->fresh()->title);

        $service->submitForReview($author, $gallery);
        $service->publish($author, $gallery);
        self::assertSame($second->id, $gallery->items()->firstOrFail()->media_id);
        self::assertSame(PublicationStatus::Archived, $old->fresh()->status);
        self::assertNotNull($first->fresh());
    }

    public function test_photo_order_changes_are_recorded_once(): void
    {
        $author = User::factory()->create();
        $first = $this->media($author);
        $second = $this->media($author);
        $workflow = app(GalleryWorkflowService::class);
        $gallery = $workflow->createDraft($author, [
            'title' => 'Galeri urutan',
            'items' => [['media_id' => $first->id], ['media_id' => $second->id]],
        ]);

        $workflow->saveDraft($author, $gallery, [
            'title' => 'Galeri urutan',
            'items' => [['media_id' => $second->id], ['media_id' => $first->id]],
        ]);

        $this->assertDatabaseCount('activity_logs', 4);
        $this->assertDatabaseHas('activity_logs', [
            'subject_type' => 'gallery',
            'subject_id' => $gallery->id,
            'action' => 'gallery.photos_reordered',
            'actor_id' => $author->id,
        ]);
    }

    public function test_homepage_uses_published_gallery_section_configuration(): void
    {
        $author = User::factory()->create();
        $first = $this->media($author);
        $first->status = 'approved';
        $first->visibility = 'public';
        $first->save();
        $second = $this->media($author);
        $second->status = 'approved';
        $second->visibility = 'public';
        $second->save();

        $workflow = app(GalleryWorkflowService::class);
        $gallery = $workflow->createDraft($author, [
            'title' => 'Dokumentasi beranda',
            'items' => [['media_id' => $first->id], ['media_id' => $second->id]],
        ]);
        $workflow->publish($author, $gallery);

        $section = HomepageSection::query()->create(['section_key' => 'gallery']);
        $revision = new ContentRevision([
            'content_type' => 'homepage_section',
            'content_id' => $section->id,
            'revision_number' => 1,
            'snapshot' => ['active' => true, 'title' => 'Foto kegiatan', 'limit' => 1],
        ]);
        $revision->created_by = $author->id;
        $revision->status = PublicationStatus::Draft;
        $revision->save();
        $section->publishRevision($revision, $author);

        $this->get(route('home'))->assertOk()
            ->assertSee('Foto kegiatan')
            ->assertSee('Dokumentasi beranda')
            ->assertSee(route('media.public-image', $first))
            ->assertDontSee(route('media.public-image', $second));

        $disabled = new ContentRevision([
            'content_type' => 'homepage_section',
            'content_id' => $section->id,
            'revision_number' => 2,
            'snapshot' => ['active' => false],
        ]);
        $disabled->created_by = $author->id;
        $disabled->status = PublicationStatus::Draft;
        $disabled->save();
        $section->publishRevision($disabled, $author);

        $this->get(route('home'))->assertOk()->assertDontSee('Dokumentasi beranda');
    }

    private function media(User $author): Media
    {
        $media = new Media([
            'disk' => 'local',
            'path' => 'test/'.uniqid().'.jpg',
            'original_name_safe' => 'foto.jpg',
            'mime_type' => 'image/jpeg',
            'size_bytes' => 100,
        ]);
        $media->uploader_id = $author->id;
        $media->save();

        return $media;
    }
}
