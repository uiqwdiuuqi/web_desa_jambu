<?php

namespace Tests\Feature;

use App\Enums\PublicationStatus;
use App\Models\ContentRevision;
use App\Models\Media;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use App\Models\UserRole;
use App\Services\ContentAssignmentService;
use App\Services\RoleAssignmentService;
use App\Services\ServiceWorkflowService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ServiceModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_public_pages_and_homepage_do_not_invent_service_information(): void
    {
        $this->get(route('public.services.index'))->assertOk()->assertSee('Belum ada informasi layanan yang diterbitkan.');
        $this->get(route('home'))->assertOk()->assertSee('Belum ada informasi layanan yang diterbitkan.');
        $this->assertDatabaseCount('services', 0);
    }

    public function test_editor_can_create_draft_and_submit_complete_service_for_review(): void
    {
        [, $editor] = $this->users();
        $this->actingAs($editor)->post(route('admin.services.store'), $this->payload(['intent' => 'review']))
            ->assertRedirect(route('admin.services.index'));
        $service = Service::query()->firstOrFail();
        $this->assertSame(PublicationStatus::PendingReview, $service->fresh()->status);
        $this->assertDatabaseHas('content_revisions', ['content_type' => 'service', 'content_id' => $service->id, 'status' => 'pending_review']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'service.created', 'subject_id' => $service->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'service.submitted_for_review', 'subject_id' => $service->id]);
        $this->get(route('public.services.show', $service))->assertNotFound();
    }

    public function test_editor_cannot_forge_direct_publication(): void
    {
        [, $editor] = $this->users();
        $this->actingAs($editor)->post(route('admin.services.store'), $this->payload(['intent' => 'publish']))->assertForbidden();
        $this->assertDatabaseCount('services', 0);
    }

    public function test_incomplete_service_cannot_be_submitted_for_review(): void
    {
        [, $editor] = $this->users();
        $this->actingAs($editor)->post(route('admin.services.store'), ['title' => 'Informasi belum lengkap', 'intent' => 'review'])
            ->assertSessionHasErrors('summary');
        $this->assertSame(PublicationStatus::Draft, Service::query()->firstOrFail()->status);
    }

    public function test_fee_requires_official_source_before_publication(): void
    {
        [, , $administrator] = $this->users();
        $this->actingAs($administrator)->post(route('admin.services.store'), $this->payload([
            'intent' => 'publish', 'official_fee' => 'Gratis', 'source' => '',
        ]))->assertSessionHasErrors('source');
        $service = Service::query()->firstOrFail();
        $this->assertSame(PublicationStatus::Draft, $service->fresh()->status);
        $this->get(route('public.services.index'))->assertDontSee('Informasi uji layanan');
    }

    public function test_administrator_can_publish_official_service_and_public_pages_show_only_published_snapshot(): void
    {
        [, , $administrator] = $this->users();
        $service = $this->createDraft($administrator);
        app(ServiceWorkflowService::class)->publish($administrator, $service);
        $this->get(route('public.services.index'))->assertOk()->assertSee('Informasi uji layanan')->assertSee('Ringkasan layanan uji');
        $this->get(route('public.services.show', $service))->assertOk()->assertSee('Persyaratan')->assertSee('Salinan KTP')->assertSee('Prosedur')->assertSee('Gratis')->assertSee('Kantor Desa Jambu');
        $this->get(route('home'))->assertOk()->assertSee('Informasi uji layanan');
        $this->assertNotNull($service->fresh()->verified_at);
        $this->assertSame($administrator->id, $service->fresh()->verified_by);
    }

    public function test_guest_cannot_access_admin_service_routes(): void
    {
        [, , $administrator] = $this->users();
        $service = $this->createDraft($administrator);
        $this->get(route('admin.services.index'))->assertRedirect(route('login'));
        $this->get(route('admin.services.show', $service))->assertRedirect(route('login'));
    }

    public function test_editor_can_view_and_edit_only_owned_or_assigned_service(): void
    {
        [, $editor, $administrator] = $this->users();
        $service = $this->createDraft($administrator);
        $otherEditor = User::factory()->create();
        app(RoleAssignmentService::class)->assign($this->superAdmin(), $otherEditor, Role::query()->where('slug', Role::EDITOR)->firstOrFail());
        $this->actingAs($otherEditor)->get(route('admin.services.show', $service))->assertForbidden();
        app(ContentAssignmentService::class)->assign($administrator, $otherEditor, 'service', $service->id);
        $this->actingAs($otherEditor)->get(route('admin.services.show', $service))->assertOk()->assertSee($service->title);
        $this->actingAs($otherEditor)->get(route('admin.services.edit', $service))->assertOk();
        $this->actingAs($editor)->get(route('admin.services.edit', $service))->assertForbidden();
        $editorDraft = $this->createDraft($editor);
        $editorDraft = $this->createDraft($editor);
    }

    public function test_super_admin_can_view_and_publish_service_without_editor_assignment(): void
    {
        [$superAdmin, $editor] = $this->users();
        $service = $this->createDraft($editor);

        $this->actingAs($superAdmin)->get(route('admin.services.edit', $service))->assertOk();
        $this->actingAs($superAdmin)->post(route('admin.services.publish', $service))->assertRedirect(route('admin.services.index'));
        $this->assertSame(PublicationStatus::Published, $service->fresh()->status);
        $this->get(route('public.services.show', $service))->assertOk()->assertSee($service->title);
    }

    public function test_editor_cannot_publish_but_administrator_plus_editor_keeps_administrator_authority(): void
    {
        [, $editor, $administrator] = $this->users();
        $service = $this->createDraft($editor);
        $this->actingAs($editor)->post(route('admin.services.publish', $service))->assertForbidden();
        $this->assertSame(PublicationStatus::Draft, $service->fresh()->status);

        app(RoleAssignmentService::class)->assign($this->superAdmin(), $editor, Role::query()->where('slug', Role::ADMINISTRATOR)->firstOrFail());
        $this->actingAs($editor)->post(route('admin.services.publish', $service))->assertRedirect(route('admin.services.index'));
        $this->assertSame(PublicationStatus::Published, $service->fresh()->status);
    }

    public function test_valid_pdf_is_private_until_publication_then_downloadable_only_through_published_service(): void
    {
        Storage::fake('local');
        [, $editor, $administrator] = $this->users();
        $service = $this->createDraft($editor, ['documents' => [[
            'file' => $this->validPdf('formulir.pdf'), 'label' => 'Formulir resmi', 'description' => 'Formulir untuk diunduh.',
        ]]]);
        $media = Media::query()->firstOrFail();
        $this->assertSame('private', $media->visibility);
        $this->actingAs($editor)->get(route('admin.services.document', [$service, $media]))->assertOk();
        $this->get(route('public.services.document', [$service, 999999]))->assertNotFound();

        app(ServiceWorkflowService::class)->submitForReview($editor, $service);
        app(ServiceWorkflowService::class)->publish($administrator, $service);
        $document = $service->documents()->firstOrFail();
        $this->assertSame('approved', $media->fresh()->status);
        $this->assertSame('public', $media->fresh()->visibility);
        $this->get(route('public.services.document', [$service, $document]))->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertSee('%PDF-', false);
    }

    public function test_invalid_pdf_content_is_rejected_before_service_is_created(): void
    {
        [, $editor] = $this->users();
        $payload = $this->payload(['document_file' => UploadedFile::fake()->createWithContent('formulir.pdf', 'ini bukan PDF'), 'document_label' => 'Formulir']);
        $this->actingAs($editor)->post(route('admin.services.store'), $payload)->assertSessionHasErrors('document_file');
        $this->assertDatabaseCount('services', 0);
    }

    public function test_oversized_pdf_is_rejected_by_application_upload_limit(): void
    {
        [, $editor] = $this->users();
        $payload = $this->payload(['document_file' => UploadedFile::fake()->create('dokumen.pdf', 10241, 'application/pdf'), 'document_label' => 'Dokumen']);
        $this->actingAs($editor)->post(route('admin.services.store'), $payload)->assertSessionHasErrors('document_file');
        $this->assertDatabaseCount('services', 0);
    }

    public function test_published_snapshot_stays_public_until_revision_is_published(): void
    {
        [, , $administrator] = $this->users();
        $service = $this->createDraft($administrator);
        $workflow = app(ServiceWorkflowService::class);
        $workflow->publish($administrator, $service);
        $this->actingAs($administrator)->put(route('admin.services.update', $service), $this->payload([
            'title' => 'Nama revisi', 'summary' => 'Ringkasan revisi', 'intent' => 'draft',
        ]))->assertRedirect(route('admin.services.edit', $service));
        $this->get(route('public.services.show', $service))->assertOk()->assertSee('Informasi uji layanan')->assertDontSee('Nama revisi');
        $this->actingAs($administrator)->post(route('admin.services.submit-review', $service))->assertRedirect(route('admin.services.index'));
        $this->actingAs($administrator)->post(route('admin.services.publish', $service))->assertRedirect(route('admin.services.index'));
        $this->get(route('public.services.show', $service))->assertOk()->assertSee('Nama revisi')->assertDontSee('Informasi uji layanan');
        $this->assertSame(2, ContentRevision::query()->where('content_type', 'service')->where('content_id', $service->id)->count());
    }

    public function test_replacing_document_keeps_old_published_file_until_new_revision_is_published(): void
    {
        Storage::fake('local');
        [, , $administrator] = $this->users();
        $service = $this->createDraft($administrator, ['documents' => [[
            'file' => $this->validPdf('lama.pdf'), 'label' => 'Dokumen lama', 'description' => 'Versi terbit lama',
        ]]]);
        $workflow = app(ServiceWorkflowService::class);
        $workflow->publish($administrator, $service);
        $oldDocument = $service->documents()->firstOrFail();
        $oldMedia = $oldDocument->media;
        $this->actingAs($administrator)->put(route('admin.services.update', $service), $this->payload([
            'intent' => 'review', 'remove_documents' => [$oldMedia->id],
            'document_file' => $this->validPdf('baru.pdf'), 'document_label' => 'Dokumen baru', 'document_description' => 'Versi baru',
        ]))->assertRedirect(route('admin.services.index'));
        $this->assertDatabaseHas('service_documents', ['id' => $oldDocument->id]);
        $this->actingAs($administrator)->post(route('admin.services.publish', $service))->assertRedirect(route('admin.services.index'));
        $this->assertDatabaseMissing('service_documents', ['id' => $oldDocument->id]);
        $this->assertSame('approved', $oldMedia->fresh()->status);
        $this->assertCount(1, $service->fresh()->documents);
        $this->assertSame('Dokumen baru', $service->fresh()->documents->first()->label);
        $this->assertTrue(Storage::disk('local')->exists($oldMedia->path));
        $this->assertDatabaseHas('activity_logs', ['action' => 'service.document_removed', 'subject_id' => $service->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'service.document_uploaded', 'subject_id' => $service->id]);
    }

    public function test_document_cannot_be_removed_from_another_service_revision(): void
    {
        Storage::fake('local');
        [, $editor] = $this->users();
        $one = $this->createDraft($editor, ['documents' => [['file' => $this->validPdf('one.pdf'), 'label' => 'Satu']]]);
        $two = $this->createDraft($editor, ['documents' => [['file' => $this->validPdf('two.pdf'), 'label' => 'Dua']]]);
        $mediaId = $one->revisions()->firstOrFail()->snapshot['documents'][0]['media_id'];
        $this->actingAs($editor)->put(route('admin.services.update', $two), $this->payload(['remove_documents' => [$mediaId]]))->assertForbidden();
        $this->assertCount(1, $two->revisions()->firstOrFail()->snapshot['documents']);
    }

    public function test_archiving_and_reopening_preserves_published_content_and_closes_pending_revision(): void
    {
        [, , $administrator] = $this->users();
        $service = $this->createDraft($administrator);
        $workflow = app(ServiceWorkflowService::class);
        $workflow->publish($administrator, $service);
        $this->actingAs($administrator)->put(route('admin.services.update', $service), $this->payload(['title' => 'Tertunda', 'intent' => 'review']))->assertRedirect(route('admin.services.index'));
        $pending = $service->revisions()->where('status', PublicationStatus::PendingReview->value)->firstOrFail();
        $this->actingAs($administrator)->post(route('admin.services.archive', $service))->assertRedirect(route('admin.services.index'));
        $this->assertSame(PublicationStatus::Archived, $pending->fresh()->status);
        $this->get(route('public.services.show', $service))->assertNotFound();
        $this->actingAs($administrator)->post(route('admin.services.reopen', $service))->assertRedirect(route('admin.services.index'));
        $this->actingAs($administrator)->post(route('admin.services.publish', $service))->assertRedirect(route('admin.services.index'));
        $this->get(route('public.services.show', $service))->assertOk()->assertSee('Informasi uji layanan')->assertDontSee('Tertunda');
    }

    public function test_admin_list_filters_and_shows_status_author_and_document_count(): void
    {
        Storage::fake('local');
        [, , $administrator] = $this->users();
        $service = $this->createDraft($administrator, ['documents' => [['file' => $this->validPdf('panduan.pdf'), 'label' => 'Panduan']]]);
        $this->actingAs($administrator)->get(route('admin.services.index', ['search' => 'Informasi uji', 'status' => 'draft']))
            ->assertOk()->assertSee('Informasi uji layanan')->assertSee($administrator->name)->assertSee('1');
        $this->assertModelExists($service);
    }

    private function createDraft(User $author, array $overrides = []): Service
    {
        return app(ServiceWorkflowService::class)->createDraft($author, $this->payload($overrides));
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Informasi uji layanan',
            'summary' => 'Ringkasan layanan uji',
            'description' => 'Penjelasan layanan uji yang cukup lengkap untuk pengguna.',
            'requirements' => "Salinan KTP\nKartu keluarga",
            'procedure' => "Datang ke kantor desa\nSampaikan keperluan kepada petugas",
            'official_time' => 'Sesuai jam pelayanan resmi',
            'official_fee' => 'Gratis',
            'location' => 'Kantor Desa Jambu',
            'source' => 'Dokumen resmi desa yang diverifikasi',
        ], $overrides);
    }

    private function validPdf(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF");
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

    private function superAdmin(): User
    {
        return User::query()->whereHas('roles', fn ($query) => $query->where('slug', Role::SUPER_ADMIN))->firstOrFail();
    }
}
