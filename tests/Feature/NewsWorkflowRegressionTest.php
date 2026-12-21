<?php

namespace Tests\Feature;

use App\Enums\PublicationStatus;
use App\Models\ContentRevision;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use App\Services\NewsWorkflowService;
use App\Services\RoleAssignmentService;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewsWorkflowRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_publish_own_draft_directly(): void
    {
        $this->seedRoles();
        $superAdmin = $this->createSuperAdmin();
        $administrator = $this->createUserWithRole($superAdmin, Role::ADMINISTRATOR);
        $news = app(NewsWorkflowService::class)->createDraft($administrator, [
            'title' => 'Berita lokal',
            'slug' => 'berita-lokal',
            'body' => 'Isi berita lokal.',
        ]);

        app(NewsWorkflowService::class)->publish($administrator, $news);

        $this->assertDatabaseHas('news', [
            'id' => $news->id,
            'status' => PublicationStatus::Published->value,
            'title' => 'Berita lokal',
        ]);
        $this->assertDatabaseHas('content_revisions', [
            'content_type' => 'news',
            'content_id' => $news->id,
            'status' => PublicationStatus::Published->value,
        ]);
    }

    public function test_published_news_stays_unchanged_while_its_revision_waits_for_review(): void
    {
        $this->seedRoles();
        $superAdmin = $this->createSuperAdmin();
        $administrator = $this->createUserWithRole($superAdmin, Role::ADMINISTRATOR);
        $editor = $this->createUserWithRole($superAdmin, Role::EDITOR);
        $workflow = app(NewsWorkflowService::class);
        $news = $workflow->createDraft($editor, [
            'title' => 'Judul lama',
            'slug' => 'judul-lama',
            'body' => 'Isi lama.',
        ]);
        $workflow->submitForReview($editor, $news);
        $workflow->publish($administrator, $news);
        $publishedNews = $news->fresh();

        $workflow->updateDraft($editor, $publishedNews, [
            'title' => 'Judul revisi',
            'slug' => 'judul-revisi',
            'body' => 'Isi revisi.',
        ]);
        $revision = $workflow->submitForReview($editor, $publishedNews->fresh());

        $this->assertDatabaseHas('news', [
            'id' => $news->id,
            'status' => PublicationStatus::Published->value,
            'title' => 'Judul lama',
        ]);
        $this->assertSame(PublicationStatus::PendingReview, $revision->fresh()->status);

        $workflow->publish($administrator, $news->fresh());

        $this->assertDatabaseHas('news', [
            'id' => $news->id,
            'status' => PublicationStatus::Published->value,
            'title' => 'Judul revisi',
        ]);
        $this->assertSame(1, ContentRevision::query()
            ->where('content_type', 'news')
            ->where('content_id', $news->id)
            ->where('status', PublicationStatus::Published->value)
            ->count());
    }

    public function test_editor_cannot_publish_a_draft(): void
    {
        $this->seedRoles();
        $superAdmin = $this->createSuperAdmin();
        $editor = $this->createUserWithRole($superAdmin, Role::EDITOR);
        $news = app(NewsWorkflowService::class)->createDraft($editor, [
            'title' => 'Draft editor',
            'slug' => 'draft-editor',
            'body' => 'Isi draft.',
        ]);

        $this->expectException(AuthorizationException::class);
        app(NewsWorkflowService::class)->publish($editor, $news);
    }

    public function test_login_denies_active_user_without_an_active_role(): void
    {
        $user = User::factory()->create(['password' => 'password']);

        $this->post(route('admin.login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_is_limited_by_account_and_source_address(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('admin.login.store'), [
                'email' => 'unknown@example.test',
                'password' => 'incorrect-password',
            ])->assertRedirect();
        }

        $this->post(route('admin.login.store'), [
            'email' => 'unknown@example.test',
            'password' => 'incorrect-password',
        ])->assertTooManyRequests();
    }

    public function test_administrator_can_open_an_editor_draft_for_editing(): void
    {
        $this->seedRoles();
        $superAdmin = $this->createSuperAdmin();
        $administrator = $this->createUserWithRole($superAdmin, Role::ADMINISTRATOR);
        $editor = $this->createUserWithRole($superAdmin, Role::EDITOR);
        $news = app(NewsWorkflowService::class)->createDraft($editor, [
            'title' => 'Draft Editor',
            'slug' => 'draft-editor-edit',
            'body' => 'Isi berita.',
        ]);

        $this->actingAs($administrator)
            ->get(route('admin.news.edit', $news))
            ->assertOk()
            ->assertSee('Draft Editor');
    }

    public function test_editor_cannot_open_another_editors_unassigned_draft(): void
    {
        $this->seedRoles();
        $superAdmin = $this->createSuperAdmin();
        $editor = $this->createUserWithRole($superAdmin, Role::EDITOR);
        $owner = $this->createUserWithRole($superAdmin, Role::EDITOR);
        $news = app(NewsWorkflowService::class)->createDraft($owner, [
            'title' => 'Bukan tugasnya',
            'slug' => 'bukan-tugas-editor',
            'body' => 'Isi berita.',
        ]);

        $this->actingAs($editor)
            ->get(route('admin.news.edit', $news))
            ->assertForbidden();
    }

    public function test_public_news_route_hides_drafts_and_shows_published_news(): void
    {
        $this->seedRoles();
        $superAdmin = $this->createSuperAdmin();
        $administrator = $this->createUserWithRole($superAdmin, Role::ADMINISTRATOR);
        $workflow = app(NewsWorkflowService::class);
        $draft = $workflow->createDraft($administrator, [
            'title' => 'Draf rahasia',
            'slug' => 'draf-rahasia',
            'body' => 'Isi draf.',
        ]);

        $this->get(route('public.news.show', $draft))->assertNotFound();

        $workflow->publish($administrator, $draft);

        $this->get(route('public.news.show', $draft->fresh()))
            ->assertOk()
            ->assertSee('Draf rahasia');
    }

    public function test_administrator_can_publish_own_published_revision_directly(): void
    {
        $this->seedRoles();
        $superAdmin = $this->createSuperAdmin();
        $administrator = $this->createUserWithRole($superAdmin, Role::ADMINISTRATOR);
        $workflow = app(NewsWorkflowService::class);
        $news = $workflow->createDraft($administrator, [
            'title' => 'Versi satu',
            'slug' => 'versi-satu',
            'body' => 'Isi satu.',
        ]);
        $workflow->publish($administrator, $news);
        $workflow->updateDraft($administrator, $news->fresh(), [
            'title' => 'Versi dua',
            'slug' => 'versi-dua',
            'body' => 'Isi dua.',
        ]);

        $this->assertDatabaseHas('news', ['id' => $news->id, 'title' => 'Versi satu']);
        $workflow->publish($administrator, $news->fresh());

        $this->assertDatabaseHas('news', ['id' => $news->id, 'title' => 'Versi dua']);
    }

    public function test_active_user_with_a_role_can_log_in(): void
    {
        $this->seedRoles();
        $user = $this->createSuperAdmin();

        $this->post(route('admin.login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_returning_published_revision_keeps_the_public_version_active(): void
    {
        $this->seedRoles();
        $superAdmin = $this->createSuperAdmin();
        $administrator = $this->createUserWithRole($superAdmin, Role::ADMINISTRATOR);
        $editor = $this->createUserWithRole($superAdmin, Role::EDITOR);
        $workflow = app(NewsWorkflowService::class);
        $news = $workflow->createDraft($editor, [
            'title' => 'Versi publik',
            'slug' => 'versi-publik',
            'body' => 'Isi publik.',
        ]);
        $workflow->submitForReview($editor, $news);
        $workflow->publish($administrator, $news);
        $workflow->updateDraft($editor, $news->fresh(), [
            'title' => 'Versi revisi',
            'slug' => 'versi-revisi',
            'body' => 'Isi revisi.',
        ]);
        $workflow->submitForReview($editor, $news->fresh());

        $workflow->requestRevision($administrator, $news->fresh(), 'Mohon lengkapi keterangan.');

        $this->assertDatabaseHas('news', ['id' => $news->id, 'status' => PublicationStatus::Published->value, 'title' => 'Versi publik']);
        $this->get(route('public.news.show', $news->fresh()))->assertOk()->assertSee('Versi publik');
        $this->assertDatabaseHas('content_revisions', ['content_type' => 'news', 'content_id' => $news->id, 'status' => PublicationStatus::RevisionRequired->value]);
    }

    public function test_archived_news_can_be_reopened_as_a_draft_by_administrator(): void
    {
        $this->seedRoles();
        $superAdmin = $this->createSuperAdmin();
        $administrator = $this->createUserWithRole($superAdmin, Role::ADMINISTRATOR);
        $workflow = app(NewsWorkflowService::class);
        $news = $workflow->createDraft($administrator, [
            'title' => 'Berita arsip',
            'slug' => 'berita-arsip',
            'body' => 'Isi arsip.',
        ]);
        $workflow->publish($administrator, $news);
        $workflow->archive($administrator, $news->fresh());

        $this->get(route('public.news.show', $news->fresh()))->assertNotFound();
        $workflow->reopen($administrator, $news->fresh());

        $this->assertDatabaseHas('news', ['id' => $news->id, 'status' => PublicationStatus::Draft->value]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'news.reopened_as_draft', 'subject_id' => $news->id]);
    }

    public function test_administrator_dashboard_displays_database_backed_summary(): void
    {
        $this->seedRoles();
        $superAdmin = $this->createSuperAdmin();

        $this->actingAs($superAdmin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Ringkasan')
            ->assertSee('Aktivitas terbaru');
    }

    public function test_administrator_can_publish_own_draft_through_the_authorized_endpoint(): void
    {
        $this->seedRoles();
        $superAdmin = $this->createSuperAdmin();
        $administrator = $this->createUserWithRole($superAdmin, Role::ADMINISTRATOR);
        $news = app(NewsWorkflowService::class)->createDraft($administrator, [
            'title' => 'Berita dari admin',
            'slug' => 'berita-dari-admin',
            'body' => 'Isi berita.',
        ]);

        $this->actingAs($administrator)
            ->post(route('admin.news.publish', $news))
            ->assertRedirect(route('admin.news.index'));

        $this->assertDatabaseHas('news', ['id' => $news->id, 'status' => PublicationStatus::Published->value]);
    }

    public function test_editor_cannot_publish_through_the_http_endpoint(): void
    {
        $this->seedRoles();
        $superAdmin = $this->createSuperAdmin();
        $editor = $this->createUserWithRole($superAdmin, Role::EDITOR);
        $news = app(NewsWorkflowService::class)->createDraft($editor, [
            'title' => 'Draft Editor',
            'slug' => 'draft-editor-route',
            'body' => 'Isi berita.',
        ]);

        $this->actingAs($editor)
            ->post(route('admin.news.publish', $news))
            ->assertForbidden();

        $this->assertDatabaseHas('news', ['id' => $news->id, 'status' => PublicationStatus::Draft->value]);
    }

    public function test_administrator_reopens_archived_news_through_the_authorized_endpoint(): void
    {
        $this->seedRoles();
        $superAdmin = $this->createSuperAdmin();
        $administrator = $this->createUserWithRole($superAdmin, Role::ADMINISTRATOR);
        $workflow = app(NewsWorkflowService::class);
        $news = $workflow->createDraft($administrator, [
            'title' => 'Berita lama',
            'slug' => 'berita-lama-route',
            'body' => 'Isi berita.',
        ]);
        $workflow->publish($administrator, $news);
        $workflow->archive($administrator, $news->fresh());

        $this->actingAs($administrator)
            ->post(route('admin.news.reopen', $news))
            ->assertRedirect(route('admin.news.index'));

        $this->assertDatabaseHas('news', ['id' => $news->id, 'status' => PublicationStatus::Draft->value]);
    }
    private function seedRoles(): void
    {
        $this->seed(RoleSeeder::class);
    }

    private function createSuperAdmin(): User
    {
        $user = User::factory()->create();
        $role = Role::query()->where('slug', Role::SUPER_ADMIN)->firstOrFail();
        UserRole::bootstrapFirstSuperAdmin($user, $role);

        return $user;
    }

    private function createUserWithRole(User $superAdmin, string $roleSlug): User
    {
        $user = User::factory()->create();
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();
        app(RoleAssignmentService::class)->assign($superAdmin, $user, $role);

        return $user;
    }
}
