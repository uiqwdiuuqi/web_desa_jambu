<?php

namespace Tests\Feature;

use App\Enums\PublicationStatus;
use App\Models\Agenda;
use App\Models\ContentRevision;
use App\Models\Media;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use App\Services\AgendaWorkflowService;
use App\Services\ContentAssignmentService;
use App\Services\RoleAssignmentService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AgendaModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_and_public_agenda_pages_show_empty_state_without_fabricated_content(): void
    {
        $this->get(route('home'))->assertOk()->assertDontSee('Agenda mendatang');
        $this->get(route('public.agendas.index'))->assertOk()->assertSee('Belum ada agenda kegiatan yang diterbitkan.');
        $this->assertDatabaseCount('agendas', 0);
    }

    public function test_editor_can_create_draft_and_submit_it_for_review(): void
    {
        [, $editor] = $this->users();

        $this->actingAs($editor)->post(route('admin.agendas.store'), $this->validPayload(['intent' => 'review']))
            ->assertRedirect(route('admin.agendas.index'));

        $agenda = Agenda::query()->firstOrFail();
        $this->assertSame(PublicationStatus::PendingReview, $agenda->status);
        $this->assertDatabaseHas('content_revisions', [
            'content_type' => 'agenda', 'content_id' => $agenda->id, 'status' => PublicationStatus::PendingReview->value,
        ]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'agenda.created', 'subject_id' => $agenda->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'agenda.submitted_for_review', 'subject_id' => $agenda->id]);
    }

    public function test_editor_cannot_publish_forged_new_agenda_request(): void
    {
        [, $editor] = $this->users();

        $this->actingAs($editor)->post(route('admin.agendas.store'), $this->validPayload(['intent' => 'publish']))
            ->assertForbidden();

        $this->assertDatabaseCount('agendas', 0);
        $this->assertDatabaseMissing('activity_logs', ['action' => 'agenda.created']);
    }

    public function test_editor_cannot_publish_existing_agenda(): void
    {
        [, $editor] = $this->users();
        $agenda = $this->createDraft($editor);

        $this->actingAs($editor)->post(route('admin.agendas.publish', $agenda))->assertForbidden();

        $this->assertSame(PublicationStatus::Draft, $agenda->fresh()->status);
    }

    public function test_published_agenda_rejects_duplicate_pending_revision_submission(): void
    {
        [, , $administrator] = $this->users();
        $agenda = $this->createDraft($administrator);
        app(AgendaWorkflowService::class)->publish($administrator, $agenda);
        $this->actingAs($administrator)->put(route('admin.agendas.update', $agenda), $this->validPayload([
            'title' => 'Perubahan menunggu review', 'intent' => 'review',
        ]))->assertRedirect(route('admin.agendas.index'));

        $this->actingAs($administrator)->post(route('admin.agendas.submit-review', $agenda))->assertForbidden();

        $this->assertSame(2, ContentRevision::query()->where('content_type', 'agenda')->where('content_id', $agenda->id)->count());
    }

    public function test_published_agenda_image_stays_active_until_replacement_is_published(): void
    {
        Storage::fake('local');
        [, , $administrator] = $this->users();
        $agenda = $this->createDraft($administrator, ['image' => UploadedFile::fake()->image('awal.jpg', 70, 70)]);
        app(AgendaWorkflowService::class)->publish($administrator, $agenda);
        $originalMediaId = $agenda->fresh()->media_id;

        $this->actingAs($administrator)->put(route('admin.agendas.update', $agenda), $this->validPayload([
            'image' => UploadedFile::fake()->image('pengganti.jpg', 70, 70), 'intent' => 'review',
        ]))->assertRedirect(route('admin.agendas.index'));
        $pendingRevision = ContentRevision::query()->where('content_type', 'agenda')->where('content_id', $agenda->id)
            ->where('status', PublicationStatus::PendingReview->value)->firstOrFail();

        $this->assertSame($originalMediaId, $agenda->fresh()->media_id);
        $this->assertSame('pending_review', Media::query()->findOrFail($pendingRevision->snapshot['media_id'])->status);
        $this->get(route('public.agendas.image', $agenda))->assertOk();

        $this->actingAs($administrator)->post(route('admin.agendas.publish', $agenda))->assertRedirect(route('admin.agendas.index'));

        $this->assertNotSame($originalMediaId, $agenda->fresh()->media_id);
        $this->assertSame('approved', Media::query()->findOrFail($agenda->fresh()->media_id)->status);
        $this->assertDatabaseHas('activity_logs', ['action' => 'agenda.image_replaced', 'subject_type' => 'media']);
    }

    public function test_administrator_can_publish_own_agenda_and_public_sees_it(): void
    {
        [, , $administrator] = $this->users();

        $this->actingAs($administrator)->post(route('admin.agendas.store'), $this->validPayload([
            'intent' => 'publish', 'title' => 'Musyawarah Warga', 'location' => 'Balai Desa',
        ]))->assertRedirect(route('admin.agendas.index'));

        $agenda = Agenda::query()->firstOrFail();
        $this->assertSame(PublicationStatus::Published, $agenda->status);
        $this->assertNotNull($agenda->published_at);
        $this->assertDatabaseHas('activity_logs', ['action' => 'agenda.published_directly', 'subject_id' => $agenda->id]);
        $this->get(route('public.agendas.index'))->assertOk()->assertSee('Musyawarah Warga')->assertSee('Balai Desa');
        $this->get(route('public.agendas.show', $agenda))->assertOk()->assertSee('Musyawarah Warga');
    }

    public function test_super_admin_can_publish_another_users_draft(): void
    {
        [$superAdmin, $editor] = $this->users();
        $agenda = $this->createDraft($editor);

        $this->actingAs($superAdmin)->post(route('admin.agendas.publish', $agenda))->assertRedirect(route('admin.agendas.index'));

        $this->assertSame(PublicationStatus::Published, $agenda->fresh()->status);
    }

    public function test_administrator_cannot_directly_publish_another_users_draft(): void
    {
        [, $editor, $administrator] = $this->users();
        $agenda = $this->createDraft($editor);

        $this->actingAs($administrator)->post(route('admin.agendas.publish', $agenda))->assertForbidden();

        $this->assertSame(PublicationStatus::Draft, $agenda->fresh()->status);
    }

    public function test_administrator_can_review_and_publish_editor_agenda(): void
    {
        [, $editor, $administrator] = $this->users();
        $agenda = $this->createDraft($editor);
        app(AgendaWorkflowService::class)->submitForReview($editor, $agenda);

        $this->actingAs($administrator)->post(route('admin.agendas.publish', $agenda))->assertRedirect(route('admin.agendas.index'));

        $this->assertSame(PublicationStatus::Published, $agenda->fresh()->status);
        $this->assertDatabaseHas('activity_logs', ['action' => 'agenda.published', 'subject_id' => $agenda->id]);
    }

    public function test_editor_cannot_archive_or_reopen_agenda(): void
    {
        [, $editor, $administrator] = $this->users();
        $agenda = $this->createDraft($administrator, ['intent' => 'published']);
        $workflow = app(AgendaWorkflowService::class);
        $workflow->publish($administrator, $agenda);
        $workflow->archive($administrator, $agenda);

        $this->actingAs($editor)->post(route('admin.agendas.reopen', $agenda))->assertForbidden();
        $this->assertSame(PublicationStatus::Archived, $agenda->fresh()->status);
    }

    public function test_administrator_editor_multi_role_keeps_administrator_permissions(): void
    {
        [$superAdmin] = $this->users();
        $multiRole = User::factory()->create();
        app(RoleAssignmentService::class)->assign($superAdmin, $multiRole, Role::query()->where('slug', Role::ADMINISTRATOR)->firstOrFail());
        app(RoleAssignmentService::class)->assign($superAdmin, $multiRole, Role::query()->where('slug', Role::EDITOR)->firstOrFail());
        $editor = User::factory()->create();
        app(RoleAssignmentService::class)->assign($superAdmin, $editor, Role::query()->where('slug', Role::EDITOR)->firstOrFail());
        $agenda = $this->createDraft($editor);
        app(AgendaWorkflowService::class)->submitForReview($editor, $agenda);

        $this->actingAs($multiRole)->post(route('admin.agendas.publish', $agenda))->assertRedirect(route('admin.agendas.index'));

        $this->assertSame(PublicationStatus::Published, $agenda->fresh()->status);
    }

    public function test_editor_can_access_assigned_agenda_but_unassigned_editor_cannot(): void
    {
        [$superAdmin, $editor, $administrator] = $this->users();
        $otherEditor = User::factory()->create();
        app(RoleAssignmentService::class)->assign($superAdmin, $otherEditor, Role::query()->where('slug', Role::EDITOR)->firstOrFail());
        $agenda = $this->createDraft($administrator);
        app(ContentAssignmentService::class)->assign($administrator, $editor, 'agenda', $agenda->id);

        $this->actingAs($editor)->get(route('admin.agendas.show', $agenda))->assertOk();
        $this->actingAs($editor)->get(route('admin.agendas.edit', $agenda))->assertOk();
        $this->actingAs($otherEditor)->get(route('admin.agendas.show', $agenda))->assertForbidden();
        $this->actingAs($otherEditor)->get(route('admin.agendas.edit', $agenda))->assertForbidden();
    }

    public function test_editor_can_edit_own_draft_but_pending_review_cannot_be_changed(): void
    {
        [, $editor, $administrator] = $this->users();
        $agenda = $this->createDraft($editor);

        $this->actingAs($editor)->put(route('admin.agendas.update', $agenda), $this->validPayload([
            'title' => 'Judul agenda berubah', 'intent' => 'draft',
        ]))->assertRedirect(route('admin.agendas.edit', $agenda));
        $this->assertSame('Judul agenda berubah', $agenda->fresh()->title);

        app(AgendaWorkflowService::class)->submitForReview($editor, $agenda->fresh());
        $this->actingAs($editor)->put(route('admin.agendas.update', $agenda), $this->validPayload(['title' => 'Tidak boleh berubah']))->assertForbidden();
        $this->assertSame(PublicationStatus::PendingReview, $agenda->fresh()->status);
    }

    public function test_end_time_must_be_after_start_time_and_no_record_is_created_on_failure(): void
    {
        [, , $administrator] = $this->users();
        $payload = $this->validPayload(['starts_at' => '2027-01-01 10:00:00', 'ends_at' => '2027-01-01 10:00:00']);

        $this->actingAs($administrator)->from(route('admin.agendas.create'))->post(route('admin.agendas.store'), $payload)
            ->assertRedirect(route('admin.agendas.create'))->assertSessionHasErrors('ends_at');

        $this->assertDatabaseCount('agendas', 0);
    }

    public function test_expired_agenda_cannot_be_published(): void
    {
        [, , $administrator] = $this->users();
        $agenda = $this->createDraft($administrator, [
            'starts_at' => now()->subHours(3)->toDateTimeString(), 'ends_at' => now()->subHour()->toDateTimeString(),
        ]);

        $this->actingAs($administrator)->from(route('admin.agendas.index'))->post(route('admin.agendas.publish', $agenda))
            ->assertRedirect(route('admin.agendas.index'))->assertSessionHasErrors('ends_at');
        $this->assertSame(PublicationStatus::Draft, $agenda->fresh()->status);
    }

    public function test_image_upload_is_private_until_publication_then_publicly_accessible(): void
    {
        Storage::fake('local');
        [, , $administrator] = $this->users();
        $payload = $this->validPayload([
            'image' => UploadedFile::fake()->image('agenda.jpg', 100, 80),
            'image_alt_text' => 'Pertemuan warga', 'image_caption' => 'Dokumentasi kegiatan',
        ]);

        $this->actingAs($administrator)->post(route('admin.agendas.store'), $payload)->assertRedirect();
        $agenda = Agenda::query()->firstOrFail();
        $revision = ContentRevision::query()->where('content_type', 'agenda')->where('content_id', $agenda->id)->firstOrFail();
        $media = Media::query()->findOrFail($revision->snapshot['media_id']);
        $this->assertSame('pending_review', $media->status);
        $this->assertSame('private', $media->visibility);
        Storage::disk('local')->assertExists($media->path);
        $this->get(route('public.agendas.image', $agenda))->assertNotFound();

        $this->actingAs($administrator)->post(route('admin.agendas.publish', $agenda))->assertRedirect();

        $this->assertSame('approved', $media->fresh()->status);
        $this->assertSame('public', $media->fresh()->visibility);
        $this->get(route('public.agendas.image', $agenda))->assertOk()->assertHeader('content-type', 'image/jpeg');
    }

    public function test_invalid_non_image_upload_is_rejected(): void
    {
        [, , $administrator] = $this->users();

        $this->actingAs($administrator)->from(route('admin.agendas.create'))->post(route('admin.agendas.store'), $this->validPayload([
            'image' => UploadedFile::fake()->create('lampiran.txt', 10, 'text/plain'),
        ]))->assertRedirect(route('admin.agendas.create'))->assertSessionHasErrors('image');

        $this->assertDatabaseCount('agendas', 0);
        $this->assertDatabaseCount('media', 0);
    }

    public function test_published_agenda_keeps_old_public_snapshot_until_revision_is_published(): void
    {
        [, , $administrator] = $this->users();
        $agenda = $this->createDraft($administrator, ['title' => 'Jadwal lama', 'body' => 'Deskripsi lama yang masih berlaku.']);
        app(AgendaWorkflowService::class)->publish($administrator, $agenda);

        $this->actingAs($administrator)->put(route('admin.agendas.update', $agenda), $this->validPayload([
            'title' => 'Jadwal terbaru', 'body' => 'Deskripsi baru yang menunggu persetujuan.', 'intent' => 'review',
        ]))->assertRedirect(route('admin.agendas.index'));

        $this->get(route('public.agendas.show', $agenda))->assertOk()->assertSee('Jadwal lama')->assertSee('Deskripsi lama yang masih berlaku.')->assertDontSee('Jadwal terbaru');
        $this->assertSame('Jadwal lama', $agenda->fresh()->title);
    }

    public function test_rejected_revision_can_be_edited_and_published_after_review(): void
    {
        [, $editor, $administrator] = $this->users();
        $agenda = $this->createDraft($editor);
        app(AgendaWorkflowService::class)->submitForReview($editor, $agenda);
        app(AgendaWorkflowService::class)->requestRevision($administrator, $agenda, 'Mohon lengkapi keterangan lokasi.');

        $this->actingAs($editor)->put(route('admin.agendas.update', $agenda), $this->validPayload([
            'location' => 'Balai Desa Jambu', 'intent' => 'review',
        ]))->assertRedirect(route('admin.agendas.index'));
        $this->actingAs($administrator)->post(route('admin.agendas.publish', $agenda))->assertRedirect(route('admin.agendas.index'));

        $this->assertSame(PublicationStatus::Published, $agenda->fresh()->status);
        $this->assertDatabaseHas('activity_logs', ['action' => 'agenda.revision_requested', 'subject_id' => $agenda->id]);
    }

    public function test_archiving_hides_agenda_and_reopening_creates_a_draft_revision(): void
    {
        [, , $administrator] = $this->users();
        $agenda = $this->createDraft($administrator);
        app(AgendaWorkflowService::class)->publish($administrator, $agenda);

        $this->actingAs($administrator)->post(route('admin.agendas.archive', $agenda))->assertRedirect(route('admin.agendas.index'));
        $this->get(route('public.agendas.show', $agenda))->assertNotFound();
        $this->actingAs($administrator)->post(route('admin.agendas.reopen', $agenda))->assertRedirect(route('admin.agendas.index'));

        $this->assertSame(PublicationStatus::Draft, $agenda->fresh()->status);
        $this->assertDatabaseHas('activity_logs', ['action' => 'agenda.archived', 'subject_id' => $agenda->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'agenda.reopened_as_draft', 'subject_id' => $agenda->id]);
        $this->assertSame(2, ContentRevision::query()->where('content_type', 'agenda')->where('content_id', $agenda->id)->count());
    }

    public function test_archiving_with_pending_revision_closes_it_before_reopen(): void
    {
        [, , $administrator] = $this->users();
        $agenda = $this->createDraft($administrator, ['title' => 'Jadwal yang diterbitkan']);
        $workflow = app(AgendaWorkflowService::class);
        $workflow->publish($administrator, $agenda);
        $this->actingAs($administrator)->put(route('admin.agendas.update', $agenda), $this->validPayload([
            'title' => 'Revisi tertunda', 'intent' => 'review',
        ]))->assertRedirect(route('admin.agendas.index'));
        $pendingRevision = ContentRevision::query()->where('content_type', 'agenda')->where('content_id', $agenda->id)
            ->where('status', PublicationStatus::PendingReview->value)->firstOrFail();

        $this->actingAs($administrator)->post(route('admin.agendas.archive', $agenda))->assertRedirect(route('admin.agendas.index'));
        $this->assertSame(PublicationStatus::Archived, $pendingRevision->fresh()->status);
        $this->assertDatabaseMissing('content_revisions', [
            'content_type' => 'agenda', 'content_id' => $agenda->id, 'status' => PublicationStatus::PendingReview->value,
        ]);

        $this->actingAs($administrator)->post(route('admin.agendas.reopen', $agenda))->assertRedirect(route('admin.agendas.index'));
        $this->actingAs($administrator)->post(route('admin.agendas.publish', $agenda))->assertRedirect(route('admin.agendas.index'));

        $this->assertSame(PublicationStatus::Published, $agenda->fresh()->status);
        $this->get(route('public.agendas.show', $agenda))->assertOk()->assertSee('Jadwal yang diterbitkan')->assertDontSee('Revisi tertunda');
    }

    public function test_public_agenda_pages_hide_unpublished_and_expired_agendas(): void
    {
        [, , $administrator] = $this->users();
        $draft = $this->createDraft($administrator, ['title' => 'Agenda draf rahasia']);
        $expired = $this->createDraft($administrator, [
            'title' => 'Agenda selesai', 'starts_at' => now()->subHours(3)->toDateTimeString(), 'ends_at' => now()->subHour()->toDateTimeString(),
        ]);
        $published = $this->createDraft($administrator, ['title' => 'Agenda akan datang']);
        app(AgendaWorkflowService::class)->publish($administrator, $published);

        $this->get(route('public.agendas.index'))->assertOk()->assertSee('Agenda akan datang')->assertDontSee('Agenda draf rahasia')->assertDontSee('Agenda selesai');
        $this->get(route('public.agendas.show', $draft))->assertNotFound();
        $this->get(route('public.agendas.show', $expired))->assertNotFound();
    }

    public function test_public_agenda_escapes_html_in_description(): void
    {
        [, , $administrator] = $this->users();
        $agenda = $this->createDraft($administrator, ['body' => '<script>alert("x")</script>Deskripsi agenda aman.']);
        app(AgendaWorkflowService::class)->publish($administrator, $agenda);

        $this->get(route('public.agendas.show', $agenda))->assertOk()->assertDontSee('<script>', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_private_image_requires_agenda_access_and_public_image_requires_published_agenda(): void
    {
        Storage::fake('local');
        [$superAdmin, $editor, $administrator] = $this->users();
        $agenda = $this->createDraft($administrator, ['image' => UploadedFile::fake()->image('private.png', 50, 50)]);
        $this->actingAs($editor)->get(route('admin.agendas.image', $agenda))->assertForbidden();
        $this->actingAs($administrator)->get(route('admin.agendas.image', $agenda))->assertOk();
        $this->get(route('public.agendas.image', $agenda))->assertNotFound();

        app(AgendaWorkflowService::class)->publish($superAdmin, $agenda);
        $this->get(route('public.agendas.image', $agenda))->assertOk();
    }

    public function test_guest_is_redirected_from_admin_agenda_routes(): void
    {
        $agendaAuthor = User::factory()->create();
        $agenda = new Agenda([
            'title' => 'Agenda uji', 'body' => 'Deskripsi agenda untuk pengujian.', 'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(), 'location' => 'Balai Desa',
        ]);
        $agenda->author_id = $agendaAuthor->id;
        $agenda->save();

        $this->get(route('admin.agendas.index'))->assertRedirect(route('login'));
        $this->get(route('admin.agendas.show', $agenda))->assertRedirect(route('login'));
    }

    public function test_editor_can_filter_agenda_list_and_list_shows_latest_activity_fields(): void
    {
        [, $editor] = $this->users();
        $agenda = $this->createDraft($editor, ['title' => 'Kerja bakti lingkungan', 'location' => 'Dusun Barat']);

        $this->actingAs($editor)->get(route('admin.agendas.index', ['search' => 'kerja bakti', 'status' => 'draft']))
            ->assertOk()->assertSee('Kerja bakti lingkungan')->assertSee('Dusun Barat')->assertSee('Diperbarui');
        $this->assertModelExists($agenda);
    }

    private function createDraft(User $author, array $overrides = []): Agenda
    {
        $attributes = $this->validPayload($overrides);
        unset($attributes['intent']);

        return app(AgendaWorkflowService::class)->createDraft($author, $attributes);
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Rapat koordinasi warga',
            'body' => 'Informasi kegiatan untuk masyarakat Desa Jambu.',
            'starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'ends_at' => now()->addDay()->addHours(2)->format('Y-m-d H:i:s'),
            'location' => 'Balai Desa Jambu',
            'intent' => 'draft',
        ], $overrides);
    }

    /** @return array{User, User, User} */
    private function users(): array
    {
        $this->seed(RoleSeeder::class);
        $superAdmin = User::factory()->create();
        UserRole::bootstrapFirstSuperAdmin($superAdmin, Role::query()->where('slug', Role::SUPER_ADMIN)->firstOrFail());

        $editor = User::factory()->create();
        app(RoleAssignmentService::class)->assign($superAdmin, $editor, Role::query()->where('slug', Role::EDITOR)->firstOrFail());

        $administrator = User::factory()->create();
        app(RoleAssignmentService::class)->assign($superAdmin, $administrator, Role::query()->where('slug', Role::ADMINISTRATOR)->firstOrFail());

        return [$superAdmin, $editor, $administrator];
    }
}
