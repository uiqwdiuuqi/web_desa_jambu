<?php

namespace Tests\Feature;

use App\Enums\PublicationStatus;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\ContentRevision;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Models\HomepageSection;
use App\Models\Media;
use App\Models\News;
use App\Models\Role;
use App\Models\Service;
use App\Models\ServiceDocument;
use App\Models\Tag;
use App\Models\User;
use App\Models\UserRole;
use App\Models\VillageProfile;
use App\Models\VillageStatistic;
use App\Services\ContentAssignmentService;
use App\Services\RoleAssignmentService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use LogicException;
use Tests\TestCase;

class DatabaseFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_migrations_create_all_foundation_tables_and_foreign_keys(): void
    {
        foreach (['users', 'roles', 'user_roles', 'village_profiles', 'village_officials', 'categories', 'tags', 'news', 'news_tags', 'announcements', 'agendas', 'galleries', 'gallery_items', 'services', 'service_documents', 'village_potentials', 'umkms', 'pages', 'media', 'settings', 'activity_logs', 'content_revisions', 'content_assignments', 'homepage_sections', 'homepage_revision_media', 'village_statistics'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table: {$table}");
        }
        $foreignKeys = Schema::getForeignKeys('news');
        $this->assertTrue(collect($foreignKeys)->contains(fn (array $key): bool => $key['columns'] === ['author_id'] && $key['foreign_table'] === 'users'));
    }

    public function test_user_email_role_slug_and_user_role_pair_are_unique(): void
    {
        $user = User::factory()->create();
        $this->assertQueryFails(fn () => User::factory()->create(['email' => $user->email]));
        $this->seed(RoleSeeder::class);
        $this->assertQueryFails(fn () => Role::query()->create(['slug' => Role::EDITOR, 'name' => 'Duplicate']));
        $superAdminRole = Role::query()->where('slug', Role::SUPER_ADMIN)->firstOrFail();
        UserRole::bootstrapFirstSuperAdmin($user, $superAdminRole);
        $role = Role::query()->where('slug', Role::EDITOR)->firstOrFail();
        app(RoleAssignmentService::class)->assign($user, $user, $role);
        $pivot = ['user_id' => $user->id, 'role_id' => $role->id, 'assigned_by' => $user->id, 'created_at' => now(), 'updated_at' => now()];
        $this->assertQueryFails(fn () => DB::table('user_roles')->insert($pivot));
    }

    public function test_profile_key_enforces_singleton_profile(): void
    {
        VillageProfile::query()->create(['village_name' => '']);
        $this->expectException(QueryException::class);
        VillageProfile::query()->create(['village_name' => '']);
    }

    public function test_news_category_and_tag_relations_work(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Berita', 'slug' => 'berita']);
        $tag = Tag::query()->create(['name' => 'Kegiatan', 'slug' => 'kegiatan']);
        $news = new News(['title' => 'Judul uji', 'slug' => 'judul-uji', 'body' => 'Isi uji']);
        $news->author_id = $user->id;
        $news->category_id = $category->id;
        $news->save();
        $news->tags()->attach($tag->id);
        $this->assertSame($category->id, $news->fresh()->category->id);
        $this->assertTrue($news->fresh()->tags->contains('id', $tag->id));
    }

    public function test_gallery_item_and_service_document_media_relations_work(): void
    {
        $user = User::factory()->create();
        $media = $this->media($user);
        $gallery = new Gallery(['title' => 'Album uji']);
        $gallery->manager_id = $user->id;
        $gallery->save();
        $item = new GalleryItem(['alt_text' => 'Gambar uji']);
        $item->gallery_id = $gallery->id;
        $item->media_id = $media->id;
        $item->save();
        $service = new Service(['title' => 'Layanan uji', 'slug' => 'layanan-uji']);
        $service->author_id = $user->id;
        $service->save();
        $document = new ServiceDocument(['label' => 'Formulir']);
        $document->service_id = $service->id;
        $document->media_id = $media->id;
        $document->save();
        $this->assertSame($media->id, $item->fresh()->media->id);
        $this->assertSame($service->id, $document->fresh()->service->id);
        $this->assertSame($media->id, $document->fresh()->media->id);
    }

    public function test_user_can_have_multiple_roles_and_assignment_records_both_users(): void
    {
        $this->seed(RoleSeeder::class);
        $superAdmin = User::factory()->create();
        $superAdminRole = Role::query()->where('slug', Role::SUPER_ADMIN)->firstOrFail();
        UserRole::bootstrapFirstSuperAdmin($superAdmin, $superAdminRole);
        $admin = User::factory()->create();
        $editor = User::factory()->create();
        $news = new News(['title' => 'Draf', 'slug' => 'draf']);
        $news->author_id = $editor->id;
        $news->save();
        $roleService = app(RoleAssignmentService::class);
        $administratorRole = Role::query()->where('slug', Role::ADMINISTRATOR)->firstOrFail();
        $editorRole = Role::query()->where('slug', Role::EDITOR)->firstOrFail();
        $roleService->assign($superAdmin, $admin, $administratorRole);
        $roleService->assign($superAdmin, $admin, $editorRole);
        $roleService->assign($superAdmin, $editor, $editorRole);
        $assignment = app(ContentAssignmentService::class)->assign($admin, $editor, 'news', $news->id);
        $this->assertCount(2, $admin->fresh()->roles);
        $this->assertSame($superAdmin->id, $admin->fresh()->roles->firstWhere('slug', Role::ADMINISTRATOR)->pivot->assigned_by);
        $this->assertSame($admin->id, $assignment->fresh()->assigner->id);
        $this->assertSame($editor->id, $assignment->fresh()->assignee->id);
        $roleService->revoke($superAdmin, $admin, $editorRole);
        $this->assertCount(1, $admin->fresh()->roles);
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.role.revoked', 'subject_id' => $admin->id]);
        $this->assertDatabaseCount('activity_logs', 6);
    }

    public function test_content_assignment_requires_active_admin_and_active_editor_recipient(): void
    {
        $this->seed(RoleSeeder::class);
        $this->expectException(AuthorizationException::class);
        app(ContentAssignmentService::class)->assign(User::factory()->create(), User::factory()->create(), 'news', 1);
    }

    public function test_content_assignment_rejects_non_editor_and_inactive_recipient(): void
    {
        $this->seed(RoleSeeder::class);
        $roles = Role::query()->get()->keyBy('slug');
        $superAdmin = User::factory()->create();
        UserRole::bootstrapFirstSuperAdmin($superAdmin, $roles[Role::SUPER_ADMIN]);
        $admin = User::factory()->create();
        $roleService = app(RoleAssignmentService::class);
        $roleService->assign($superAdmin, $admin, $roles[Role::ADMINISTRATOR]);
        $recipient = User::factory()->create();
        $service = app(ContentAssignmentService::class);
        try {
            $service->assign($admin, $recipient, 'news', 1);
            $this->fail('A user without the Editor role received a content assignment.');
        } catch (LogicException) {
            $this->assertTrue(true);
        }
        $roleService->assign($superAdmin, $recipient, $roles[Role::EDITOR]);
        $recipient->is_active = false;
        $recipient->save();
        $this->expectException(LogicException::class);
        $service->assign($admin, $recipient, 'news', 1);
    }

    public function test_editor_access_requires_active_assignment_and_cancellation_is_logged(): void
    {
        $this->seed(RoleSeeder::class);
        $roles = Role::query()->get()->keyBy('slug');
        $superAdmin = User::factory()->create();
        UserRole::bootstrapFirstSuperAdmin($superAdmin, $roles[Role::SUPER_ADMIN]);
        $admin = User::factory()->create();
        $editor = User::factory()->create();
        $otherEditor = User::factory()->create();
        $roleService = app(RoleAssignmentService::class);
        $roleService->assign($superAdmin, $admin, $roles[Role::ADMINISTRATOR]);
        $roleService->assign($superAdmin, $editor, $roles[Role::EDITOR]);
        $roleService->assign($superAdmin, $otherEditor, $roles[Role::EDITOR]);
        $news = new News(['title' => 'Draf', 'slug' => 'assignment-access']);
        $news->author_id = $editor->id;
        $news->save();
        $service = app(ContentAssignmentService::class);
        $assignment = $service->assign($admin, $editor, 'news', $news->id);
        $service->assertEditorCanAccess($editor, 'news', $news->id);
        try {
            $service->assertEditorCanAccess($otherEditor, 'news', $news->id);
            $this->fail('An Editor without an assignment accessed the content.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }
        $this->assertTrue($service->cancel($admin, $assignment));
        $this->assertDatabaseHas('activity_logs', ['action' => 'content_assignment.cancelled', 'subject_id' => $news->id]);
        $this->assertDatabaseCount('activity_logs', 6);
        $this->expectException(AuthorizationException::class);
        $service->assertEditorCanAccess($editor, 'news', $news->id);
    }

    public function test_only_active_super_admin_can_assign_roles_and_roles_are_fixed(): void
    {
        $this->seed(RoleSeeder::class);
        $actor = User::factory()->create();
        $target = User::factory()->create();
        $editorRole = Role::query()->where('slug', Role::EDITOR)->firstOrFail();
        $this->expectException(AuthorizationException::class);
        app(RoleAssignmentService::class)->assign($actor, $target, $editorRole);
    }

    public function test_null_role_assigner_is_restricted_to_bootstrap_helper(): void
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create();
        $role = Role::query()->where('slug', Role::SUPER_ADMIN)->firstOrFail();
        $this->expectException(LogicException::class);
        $user->roles()->attach($role->id, ['assigned_by' => null]);
    }

    public function test_unknown_system_role_cannot_be_created(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Role::query()->create(['slug' => 'publisher', 'name' => 'Publisher']);
    }

    public function test_last_active_super_admin_cannot_be_deactivated(): void
    {
        $this->seed(RoleSeeder::class);
        $role = Role::query()->where('slug', Role::SUPER_ADMIN)->firstOrFail();
        $user = User::factory()->create();
        UserRole::bootstrapFirstSuperAdmin($user, $role);
        $user->is_active = false;
        $this->expectException(LogicException::class);
        $user->save();
    }

    public function test_revision_stores_json_and_rejects_non_allowlisted_targets(): void
    {
        $user = User::factory()->create();
        $news = new News(['title' => 'Draf', 'slug' => 'draf-revisi']);
        $news->author_id = $user->id;
        $news->save();
        $revision = new ContentRevision(['content_type' => 'news', 'content_id' => $news->id, 'revision_number' => 1, 'snapshot' => ['title' => 'Snapshot']]);
        $revision->created_by = $user->id;
        $revision->save();
        $this->assertSame(['title' => 'Snapshot'], $revision->fresh()->snapshot);
        $invalid = new ContentRevision(['content_type' => 'users', 'content_id' => $user->id, 'revision_number' => 1, 'snapshot' => []]);
        $invalid->created_by = $user->id;
        $this->expectException(InvalidArgumentException::class);
        $invalid->save();
    }

    public function test_homepage_published_revision_must_belong_to_section_and_be_published(): void
    {
        $user = User::factory()->create();
        $section = HomepageSection::query()->create(['section_key' => 'hero']);
        $other = HomepageSection::query()->create(['section_key' => 'contact']);
        $revision = new ContentRevision(['content_type' => 'homepage_section', 'content_id' => $other->id, 'revision_number' => 1, 'snapshot' => ['title' => 'Hero']]);
        $revision->created_by = $user->id;
        $revision->status = PublicationStatus::Published;
        $revision->published_by = $user->id;
        $revision->published_at = now();
        $revision->save();
        $section->published_revision_id = $revision->id;
        $this->expectException(InvalidArgumentException::class);
        $section->save();
    }

    public function test_homepage_publication_sets_pointer_actor_and_time_atomically(): void
    {
        $user = User::factory()->create();
        $section = HomepageSection::query()->create(['section_key' => 'hero']);
        $revision = new ContentRevision(['content_type' => 'homepage_section', 'content_id' => $section->id, 'revision_number' => 1, 'snapshot' => ['title' => 'Judul']]);
        $revision->created_by = $user->id;
        $revision->save();
        $section->publishRevision($revision, $user);
        $this->assertSame($revision->id, $section->fresh()->published_revision_id);
        $this->assertSame(PublicationStatus::Published, $revision->fresh()->status);
        $this->assertSame($user->id, $revision->fresh()->published_by);
        $this->assertNotNull($revision->fresh()->published_at);
        $this->assertDatabaseHas('activity_logs', ['action' => 'homepage_revision.published', 'subject_id' => $section->id, 'actor_id' => $user->id]);
    }

    public function test_statistics_cannot_be_published_without_verification_metadata(): void
    {
        $statistic = new VillageStatistic(['label' => 'Statistik uji']);
        $statistic->status = PublicationStatus::Published;
        $this->expectException(InvalidArgumentException::class);
        $statistic->save();
    }

    public function test_role_seeder_is_idempotent_and_creates_no_user_account(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);
        $this->assertDatabaseCount('roles', 3);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_bootstrap_command_creates_first_super_admin_once_without_default_password(): void
    {
        $this->seed(RoleSeeder::class);
        $this->artisan('app:bootstrap-super-admin')->expectsQuestion('Name', 'User Uji')->expectsQuestion('Email', 'test-admin@example.test')
            ->expectsQuestion('Password (minimum 12 characters)', 'phrase-yang-panjang-123')->expectsQuestion('Confirm password', 'phrase-yang-panjang-123')->assertExitCode(0);
        $user = User::query()->where('email', 'test-admin@example.test')->firstOrFail();
        $this->assertNotSame('phrase-yang-panjang-123', $user->password);
        $this->assertTrue($user->roles->contains('slug', Role::SUPER_ADMIN));
        $this->artisan('app:bootstrap-super-admin')->expectsOutput('A Super Admin role is already assigned.')->assertExitCode(1);
    }

    public function test_last_active_super_admin_role_cannot_be_detached(): void
    {
        $this->seed(RoleSeeder::class);
        $role = Role::query()->where('slug', Role::SUPER_ADMIN)->firstOrFail();
        $user = User::factory()->create();
        UserRole::bootstrapFirstSuperAdmin($user, $role);
        $this->expectException(LogicException::class);
        app(RoleAssignmentService::class)->revoke($user, $user, $role);
    }

    public function test_activity_actor_may_be_null_only_for_system_or_bootstrap_events(): void
    {
        $log = new ActivityLog(['action' => 'manual.change']);
        $this->expectException(InvalidArgumentException::class);
        $log->save();
    }

    public function test_activity_log_rejects_secret_metadata(): void
    {
        $log = new ActivityLog(['action' => 'test', 'metadata' => ['access_token' => 'not-stored']]);
        $log->actor_id = User::factory()->create()->id;
        $this->expectException(InvalidArgumentException::class);
        $log->save();
    }

    private function assertQueryFails(callable $callback): void
    {
        try {
            $callback();
            $this->fail('An invalid duplicate was accepted.');
        } catch (QueryException) {
            $this->assertTrue(true);
        }
    }

    private function media(User $uploader): Media
    {
        $media = new Media(['disk' => 'private', 'path' => 'unit/test.webp', 'original_name_safe' => 'test.webp', 'mime_type' => 'image/webp', 'size_bytes' => 1024]);
        $media->uploader_id = $uploader->id;
        $media->status = 'approved';
        $media->visibility = 'public';
        $media->save();

        return $media;
    }
}
