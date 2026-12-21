<?php

namespace Tests\Feature;

use App\Enums\PublicationStatus;
use App\Models\Announcement;
use App\Models\ContentRevision;
use App\Models\Media;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use App\Services\AnnouncementWorkflowService;
use App\Services\ContentAssignmentService;
use App\Services\RoleAssignmentService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AnnouncementModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_and_public_announcement_list_load_without_fabricated_content(): void
    {
        $this->get(route('home'))->assertOk()->assertDontSee('Pengumuman terbaru');
        $this->get(route('public.announcements.index'))->assertOk()->assertSee('Belum ada pengumuman yang diterbitkan.');
        $this->assertDatabaseCount('announcements', 0);
    }

    public function test_editor_can_save_and_submit_announcement_for_review(): void
    {
        [$superAdmin, $editor] = $this->users();

        $this->actingAs($editor)->post(route('admin.announcements.store'), $this->validPayload([
            'intent' => 'review',
        ]))->assertRedirect(route('admin.announcements.index'));

        $announcement = Announcement::query()->firstOrFail();
        $this->assertSame(PublicationStatus::PendingReview, $announcement->status);
        $this->assertDatabaseHas('content_revisions', [
            'content_type' => 'announcement', 'content_id' => $announcement->id,
            'status' => PublicationStatus::PendingReview->value,
        ]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'announcement.submitted_for_review', 'subject_id' => $announcement->id]);
    }

    public function test_editor_cannot_publish_even_if_request_is_forged(): void
    {
        [, $editor] = $this->users();

        $this->actingAs($editor)->post(route('admin.announcements.store'), $this->validPayload([
            'intent' => 'publish',
        ]))->assertForbidden();

        $this->assertDatabaseCount('announcements', 0);
        $this->get(route('public.announcements.index'))->assertDontSee('Informasi layanan desa');
    }

    public function test_administrator_can_publish_own_announcement_and_public_reads_published_snapshot(): void
    {
        [, , $administrator] = $this->users();

        $this->actingAs($administrator)->post(route('admin.announcements.store'), $this->validPayload([
            'intent' => 'publish',
            'title' => 'Informasi layanan desa',
            'body' => "## Jadwal\n\nLayanan dibuka **hari kerja**.",
        ]))->assertRedirect(route('admin.announcements.index'));

        $announcement = Announcement::query()->firstOrFail();
        $this->assertSame(PublicationStatus::Published, $announcement->status);
        $this->assertNotNull($announcement->published_revision_id);
        $this->assertStringContainsString('Layanan dibuka', $announcement->publishedRevision->snapshot['body'] ?? '');
        $this->get(route('public.announcements.index'))->assertOk()->assertSee('Informasi layanan desa');
        $this->get(route('public.announcements.show', $announcement->slug))
            ->assertOk()->assertSee('Layanan dibuka')->assertSee('<strong>hari kerja</strong>', false);
        $this->assertDatabaseHas('activity_logs', ['action' => 'announcement.published_directly', 'subject_id' => $announcement->id]);
    }

    public function test_public_announcement_renders_markdown_without_raw_html(): void
    {
        [, , $administrator] = $this->users();
        $workflow = app(AnnouncementWorkflowService::class);
        $announcement = $workflow->createDraft($administrator, $this->validPayload([
            'title' => 'Informasi aman',
            'body' => '<script>alert("x")</script>Isi pengumuman yang aman.',
        ]));
        $workflow->publish($administrator, $announcement);

        $this->get(route('public.announcements.show', $announcement->slug))
            ->assertOk()->assertDontSee('<script>', false);
    }

    public function test_unpublished_announcement_is_not_reachable_by_public_slug(): void
    {
        [, , $administrator] = $this->users();
        $announcement = app(AnnouncementWorkflowService::class)->createDraft($administrator, $this->validPayload());

        $this->get(route('public.announcements.show', $announcement->slug))->assertNotFound();
        $this->get(route('public.announcements.index'))->assertDontSee($announcement->title);
    }

    public function test_cover_upload_is_private_until_published_then_served_from_private_disk_route(): void
    {
        Storage::fake('local');
        [, , $administrator] = $this->users();
        $payload = $this->validPayload([
            'intent' => 'publish',
            'cover_image' => UploadedFile::fake()->image('foto-kegiatan.jpg', 100, 80),
            'cover_alt_text' => 'Kegiatan warga',
        ]);

        $this->actingAs($administrator)->post(route('admin.announcements.store'), $payload)
            ->assertRedirect(route('admin.announcements.index'));

        $announcement = Announcement::query()->firstOrFail();
        $revision = ContentRevision::query()->findOrFail($announcement->published_revision_id);
        $asset = $revision->announcementMedia()->where('kind', 'cover')->firstOrFail();
        $this->assertSame('approved', $asset->media->status);
        $this->assertSame('public', $asset->media->visibility);
        $this->get(route('public.announcements.file', [$announcement->slug, $asset]))
            ->assertOk()->assertHeader('Content-Type', 'image/jpeg')->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_admin_navigation_and_announcement_routes_are_role_protected(): void
    {
        [, $editor] = $this->users();
        $this->get(route('admin.announcements.index'))->assertRedirect(route('login'));
        $this->actingAs($editor)->get(route('admin.announcements.index'))->assertOk()->assertSee('Pengumuman');
        $this->actingAs($editor)->get(route('admin.announcements.create'))->assertOk()->assertSee('Simpan draf')->assertSee('Simpan dan ajukan review');

    }

    public function test_editor_can_access_only_owned_or_assigned_announcements_and_administrator_can_review_all(): void
    {
        [$superAdmin, $editor, $administrator] = $this->users();
        $otherEditor = User::factory()->create();
        app(RoleAssignmentService::class)->assign($superAdmin, $otherEditor, Role::query()->where('slug', Role::EDITOR)->firstOrFail());
        $workflow = app(AnnouncementWorkflowService::class);
        $announcement = $workflow->createDraft($editor, $this->validPayload(['slug' => 'akses-assignment']));

        $this->actingAs($otherEditor)->get(route('admin.announcements.show', $announcement))->assertForbidden();
        app(ContentAssignmentService::class)->assign($administrator, $otherEditor, 'announcement', $announcement->id);
        $this->actingAs($otherEditor)->get(route('admin.announcements.show', $announcement))->assertOk();
        $this->actingAs($administrator)->get(route('admin.announcements.show', $announcement))->assertOk();
    }

    public function test_reviewer_can_return_editor_submission_with_a_note(): void
    {
        [, $editor, $administrator] = $this->users();
        $workflow = app(AnnouncementWorkflowService::class);
        $announcement = $workflow->createDraft($editor, $this->validPayload(['slug' => 'minta-revisi']));
        $workflow->submitForReview($editor, $announcement);

        $this->actingAs($administrator)->post(route('admin.announcements.request-revision', $announcement), ['note' => 'Perbaiki waktu kegiatan.'])
            ->assertRedirect(route('admin.announcements.index'));
        $announcement->refresh();
        $revision = $announcement->revisions()->latest('revision_number')->firstOrFail();
        $this->assertSame(PublicationStatus::RevisionRequired, $announcement->status);
        $this->assertSame(PublicationStatus::RevisionRequired, $revision->status);
        $this->actingAs($editor)->get(route('admin.announcements.show', $announcement))->assertOk()->assertSee('Perbaiki waktu kegiatan.');
    }

    public function test_published_revision_stays_public_until_a_new_snapshot_is_published(): void
    {
        [, , $administrator] = $this->users();
        $workflow = app(AnnouncementWorkflowService::class);
        $announcement = $workflow->createDraft($administrator, $this->validPayload([
            'slug' => 'snapshot-berubah', 'title' => 'Versi pertama', 'body' => 'Isi versi pertama.',
        ]));
        $workflow->publish($administrator, $announcement);
        $announcement->refresh();
        $workflow->updateDraft($administrator, $announcement, $this->validPayload([
            'slug' => 'snapshot-berubah', 'title' => 'Versi kedua', 'body' => 'Isi versi kedua.',
        ]));

        $this->get(route('public.announcements.show', $announcement->slug))->assertOk()->assertSee('Versi pertama')->assertDontSee('Versi kedua');
        $workflow->submitForReview($administrator, $announcement->fresh());
        $workflow->publish($administrator, $announcement->fresh());
        $this->get(route('public.announcements.show', $announcement->slug))->assertOk()->assertSee('Versi kedua')->assertDontSee('Isi versi pertama.');
    }

    public function test_archived_announcement_is_hidden_and_reopens_as_draft(): void
    {
        [, , $administrator] = $this->users();
        $workflow = app(AnnouncementWorkflowService::class);
        $announcement = $workflow->createDraft($administrator, $this->validPayload(['slug' => 'arsip-aman']));
        $workflow->publish($administrator, $announcement);
        $workflow->archive($administrator, $announcement->fresh());
        $this->get(route('public.announcements.show', $announcement->slug))->assertNotFound();
        $this->get(route('public.announcements.index'))->assertDontSee('Informasi layanan desa');

        $workflow->reopen($administrator, $announcement->fresh());
        $this->assertSame(PublicationStatus::Draft, $announcement->fresh()->status);
        $this->get(route('public.announcements.show', $announcement->slug))->assertNotFound();
    }

    public function test_valid_pdf_is_private_until_published_then_downloads_as_attachment(): void
    {
        Storage::fake('local');
        [, , $administrator] = $this->users();
        $pdf = UploadedFile::fake()->createWithContent('surat-asli.pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF");
        $this->actingAs($administrator)->post(route('admin.announcements.store'), $this->validPayload([
            'slug' => 'pdf-terbit', 'intent' => 'publish',
            'attachments' => [['file' => $pdf, 'label' => 'Surat edaran']],
        ]))->assertRedirect(route('admin.announcements.index'));
        $announcement = Announcement::query()->firstOrFail();
        $asset = $announcement->publishedRevision->announcementMedia()->where('kind', 'attachment')->firstOrFail();
        $this->assertNotSame('surat-asli.pdf', basename($asset->media->path));
        $this->get(route('public.announcements.file', [$announcement->slug, $asset]))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('Content-Disposition', 'attachment; filename="surat-asli.pdf"');
    }

    public function test_non_pdf_file_is_rejected_for_attachment(): void
    {
        [, , $administrator] = $this->users();
        $fakePdf = UploadedFile::fake()->createWithContent('not-a-pdf.pdf', 'This is plain text.');
        $this->actingAs($administrator)->post(route('admin.announcements.store'), $this->validPayload([
            'slug' => 'pdf-palsu', 'attachments' => [['file' => $fakePdf, 'label' => 'Dokumen palsu']],
        ]))->assertSessionHasErrors('attachments.0.file');
        $this->assertDatabaseCount('announcements', 0);
    }

    public function test_homepage_displays_only_published_announcements(): void
    {
        [, , $administrator] = $this->users();
        $workflow = app(AnnouncementWorkflowService::class);
        $draft = $workflow->createDraft($administrator, $this->validPayload(['slug' => 'draf-home', 'title' => 'Draf rahasia']));
        $published = $workflow->createDraft($administrator, $this->validPayload(['slug' => 'terbit-home', 'title' => 'Informasi terbaru']));
        $workflow->publish($administrator, $published);

        $this->get(route('home'))->assertOk()->assertSee('Informasi terbaru')->assertDontSee('Draf rahasia');
    }

    public function test_public_list_paginates_published_announcements(): void
    {
        [, , $administrator] = $this->users();
        $workflow = app(AnnouncementWorkflowService::class);
        for ($index = 1; $index <= 10; $index++) {
            $announcement = $workflow->createDraft($administrator, $this->validPayload([
                'slug' => 'pagination-'.$index, 'title' => 'Pemberitahuan '.$index,
            ]));
            $workflow->publish($administrator, $announcement);
        }

        $this->get(route('public.announcements.index'))->assertOk()->assertSee('Pemberitahuan 10')->assertSee('page=2');
    }

    public function test_editor_submission_can_be_reviewed_and_published_by_administrator(): void
    {
        [, $editor, $administrator] = $this->users();
        $this->actingAs($editor)->post(route('admin.announcements.store'), $this->validPayload([
            'slug' => 'review-dan-terbit', 'intent' => 'review',
        ]))->assertRedirect(route('admin.announcements.index'));
        $announcement = Announcement::query()->firstOrFail();

        $this->actingAs($administrator)->get(route('admin.announcements.show', $announcement))
            ->assertOk()->assertSee('Riwayat aktivitas')->assertSee('Terbitkan pengumuman');
        $this->actingAs($administrator)->post(route('admin.announcements.publish', $announcement))
            ->assertRedirect(route('admin.announcements.index'));
        $this->get(route('public.announcements.show', $announcement->slug))->assertOk()->assertSee($announcement->title);
    }

    public function test_editor_can_update_own_draft_but_not_another_editors_draft(): void
    {
        [$superAdmin, $editor] = $this->users();
        $otherEditor = User::factory()->create();
        app(RoleAssignmentService::class)->assign($superAdmin, $otherEditor, Role::query()->where('slug', Role::EDITOR)->firstOrFail());
        $workflow = app(AnnouncementWorkflowService::class);
        $owned = $workflow->createDraft($editor, $this->validPayload(['slug' => 'draf-milik-editor']));
        $others = $workflow->createDraft($otherEditor, $this->validPayload(['slug' => 'draf-editor-lain']));

        $this->actingAs($editor)->put(route('admin.announcements.update', $owned), $this->validPayload([
            'slug' => 'draf-milik-editor', 'title' => 'Judul diperbarui', 'intent' => 'draft',
        ]))->assertRedirect(route('admin.announcements.edit', $owned));
        $this->assertSame('Judul diperbarui', $owned->fresh()->title);
        $this->actingAs($editor)->put(route('admin.announcements.update', $owned), $this->validPayload([
            'slug' => 'draf-milik-editor', 'title' => 'Tidak boleh berubah', 'intent' => 'publish',
        ]))->assertForbidden();
        $this->assertSame('Judul diperbarui', $owned->fresh()->title);

        $this->actingAs($editor)->get(route('admin.announcements.edit', $others))->assertForbidden();
    }

    public function test_cover_image_jpeg_png_and_webp_are_accepted(): void
    {
        Storage::fake('local');
        [, , $administrator] = $this->users();
        foreach (['jpg', 'png', 'webp'] as $extension) {
            $this->actingAs($administrator)->post(route('admin.announcements.store'), $this->validPayload([
                'slug' => 'gambar-'.$extension,
                'cover_image' => UploadedFile::fake()->image('nama-asli.'.$extension, 120, 90),
            ]))->assertRedirect();
        }
        $this->assertDatabaseCount('announcements', 3);
        $this->assertDatabaseCount('media', 3);
        foreach (Media::query()->get() as $media) {
            $this->assertNotSame('nama-asli.'.$media->id, basename($media->path));
            $this->assertSame('pending_review', $media->status);
            $this->assertSame('private', $media->visibility);
        }
    }

    public function test_fake_image_is_rejected(): void
    {
        [, , $administrator] = $this->users();
        $fakeImage = UploadedFile::fake()->createWithContent('bukan-gambar.jpg', 'Ini bukan isi gambar.');
        $this->actingAs($administrator)->post(route('admin.announcements.store'), $this->validPayload([
            'slug' => 'gambar-palsu', 'cover_image' => $fakeImage,
        ]))->assertSessionHasErrors('cover_image');
        $this->assertDatabaseCount('announcements', 0);
    }

    public function test_draft_cover_is_private_and_editor_must_have_access(): void
    {
        Storage::fake('local');
        [, $editor] = $this->users();
        $this->actingAs($editor)->post(route('admin.announcements.store'), $this->validPayload([
            'slug' => 'gambar-draf-privat', 'cover_image' => UploadedFile::fake()->image('privat.png'),
        ]))->assertRedirect();
        $announcement = Announcement::query()->firstOrFail();
        $asset = $announcement->revisions()->firstOrFail()->announcementMedia()->firstOrFail();

        $this->get(route('public.announcements.file', [$announcement->slug, $asset]))->assertNotFound();
        $this->actingAs($editor)->get(route('admin.announcements.file', [$announcement, $asset]))->assertOk();
    }

    public function test_pdf_over_ten_megabytes_is_rejected(): void
    {
        [, , $administrator] = $this->users();
        $largePdf = UploadedFile::fake()->create('surat.pdf', 10241, 'application/pdf');
        $this->actingAs($administrator)->post(route('admin.announcements.store'), $this->validPayload([
            'slug' => 'pdf-terlalu-besar', 'attachments' => [['file' => $largePdf, 'label' => 'File besar']],
        ]))->assertSessionHasErrors('attachments.0.file');
    }

    public function test_super_admin_can_publish_own_announcement_directly(): void
    {
        [$superAdmin] = $this->users();
        $this->actingAs($superAdmin)->post(route('admin.announcements.store'), $this->validPayload([
            'slug' => 'terbit-super-admin', 'intent' => 'publish',
        ]))->assertRedirect(route('admin.announcements.index'));
        $this->assertDatabaseHas('announcements', ['slug' => 'terbit-super-admin', 'status' => PublicationStatus::Published->value]);
    }

    public function test_administrator_editor_combination_keeps_administrator_rights_without_super_admin_access(): void
    {
        [$superAdmin, $editor, $administrator] = $this->users();
        app(RoleAssignmentService::class)->assign($superAdmin, $editor, Role::query()->where('slug', Role::ADMINISTRATOR)->firstOrFail());
        $announcement = app(AnnouncementWorkflowService::class)->createDraft($editor, $this->validPayload(['slug' => 'multi-role']));

        $this->actingAs($editor)->get(route('admin.announcements.show', $announcement))->assertOk();
        $this->actingAs($editor)->post(route('admin.announcements.publish', $announcement))->assertRedirect(route('admin.announcements.index'));
        $this->actingAs($administrator)->get(route('admin.users.index'))->assertForbidden();
        $this->assertFalse($editor->fresh()->roles()->where('slug', Role::SUPER_ADMIN)->exists());
    }

    public function test_more_than_five_pdf_attachments_are_rejected(): void
    {
        [, , $administrator] = $this->users();
        $attachments = [];
        for ($index = 1; $index <= 6; $index++) {
            $attachments[] = [
                'file' => UploadedFile::fake()->createWithContent('surat-'.$index.'.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF"),
                'label' => 'Dokumen '.$index,
            ];
        }
        $this->actingAs($administrator)->post(route('admin.announcements.store'), $this->validPayload([
            'slug' => 'terlalu-banyak-pdf', 'attachments' => $attachments,
        ]))->assertSessionHasErrors('attachments');
        $this->assertDatabaseCount('announcements', 0);
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Informasi layanan desa',
            'slug' => 'informasi-layanan-desa',
            'summary' => 'Informasi penting bagi masyarakat Desa Jambu.',
            'body' => 'Isi pengumuman resmi untuk masyarakat Desa Jambu.',
            'priority' => 0,
            'valid_from' => null,
            'valid_until' => null,
            'intent' => 'draft',
        ], $overrides);
    }

    /** @return array{User, User, User} */
    private function users(): array
    {
        $this->seed(RoleSeeder::class);
        $superAdmin = User::factory()->create();
        $superAdminRole = Role::query()->where('slug', Role::SUPER_ADMIN)->firstOrFail();
        UserRole::bootstrapFirstSuperAdmin($superAdmin, $superAdminRole);

        $editor = User::factory()->create();
        app(RoleAssignmentService::class)->assign($superAdmin, $editor, Role::query()->where('slug', Role::EDITOR)->firstOrFail());

        $administrator = User::factory()->create();
        app(RoleAssignmentService::class)->assign($superAdmin, $administrator, Role::query()->where('slug', Role::ADMINISTRATOR)->firstOrFail());

        return [$superAdmin, $editor, $administrator];
    }
}
