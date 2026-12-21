<?php

namespace Tests\Feature;

use App\Enums\PublicationStatus;
use App\Models\ContentRevision;
use App\Models\Gallery;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use App\Services\ContentAssignmentService;
use App\Services\RoleAssignmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class GalleryPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_super_admin_can_perform_all_gallery_abilities(): void
    {
        ['superAdmin' => $superAdmin] = $this->users();
        $gallery = $this->gallery($superAdmin);

        $this->assertGalleryAbilities($superAdmin, $gallery, true);
    }

    public function test_inactive_super_admin_is_denied_all_gallery_abilities(): void
    {
        ['superAdmin' => $superAdmin, 'roles' => $roles] = $this->users();
        $anotherSuperAdmin = User::factory()->create();
        app(RoleAssignmentService::class)->assign($superAdmin, $anotherSuperAdmin, $roles[Role::SUPER_ADMIN]);
        $superAdmin->is_active = false;
        $superAdmin->save();
        $gallery = $this->gallery($anotherSuperAdmin);

        $this->assertGalleryAbilities($superAdmin, $gallery, false);
    }

    public function test_administrator_can_manage_galleries_created_by_others(): void
    {
        ['administrator' => $administrator, 'editor' => $editor] = $this->users();
        $gallery = $this->gallery($editor);
        $this->revision($editor, $gallery, PublicationStatus::Draft);

        $this->assertTrue(Gate::forUser($administrator)->allows('viewAny', Gallery::class));
        $this->assertTrue(Gate::forUser($administrator)->allows('create', Gallery::class));
        $this->assertTrue(Gate::forUser($administrator)->allows('view', $gallery));
        $this->assertTrue(Gate::forUser($administrator)->allows('update', $gallery));
        $this->assertTrue(Gate::forUser($administrator)->allows('submitForReview', $gallery));
    }

    public function test_administrator_can_review_and_publish_editor_gallery_with_pending_revision(): void
    {
        ['administrator' => $administrator, 'editor' => $editor] = $this->users();
        $gallery = $this->gallery($editor, PublicationStatus::PendingReview);
        $this->revision($editor, $gallery, PublicationStatus::PendingReview);

        $this->assertTrue(Gate::forUser($administrator)->allows('review', $gallery));
        $this->assertTrue(Gate::forUser($administrator)->allows('publish', $gallery));
        $this->assertTrue(Gate::forUser($administrator)->allows('requestRevision', $gallery));
    }

    public function test_administrator_can_archive_published_gallery_and_reopen_archived_gallery(): void
    {
        ['administrator' => $administrator, 'editor' => $editor] = $this->users();
        $published = $this->gallery($editor, PublicationStatus::Published);
        $archived = $this->gallery($editor, PublicationStatus::Archived);

        $this->assertTrue(Gate::forUser($administrator)->allows('archive', $published));
        $this->assertTrue(Gate::forUser($administrator)->allows('reopen', $archived));
        $this->assertFalse(Gate::forUser($administrator)->allows('archive', $archived));
        $this->assertFalse(Gate::forUser($administrator)->allows('reopen', $published));
    }

    public function test_administrator_can_directly_publish_own_draft_but_not_editor_draft(): void
    {
        ['administrator' => $administrator, 'editor' => $editor] = $this->users();
        $administratorDraft = $this->gallery($administrator);
        $this->revision($administrator, $administratorDraft, PublicationStatus::Draft);
        $editorDraft = $this->gallery($editor);
        $this->revision($editor, $editorDraft, PublicationStatus::Draft);

        $this->assertTrue(Gate::forUser($administrator)->allows('publish', $administratorDraft));
        $this->assertFalse(Gate::forUser($administrator)->allows('publish', $editorDraft));
    }

    public function test_editor_can_access_gallery_they_created(): void
    {
        ['editor' => $editor] = $this->users();
        $gallery = $this->gallery($editor);
        $this->revision($editor, $gallery, PublicationStatus::Draft);

        $this->assertTrue(Gate::forUser($editor)->allows('view', $gallery));
        $this->assertTrue(Gate::forUser($editor)->allows('update', $gallery));
        $this->assertTrue(Gate::forUser($editor)->allows('submitForReview', $gallery));
    }

    public function test_editor_can_access_gallery_with_active_assignment(): void
    {
        ['administrator' => $administrator, 'editor' => $editor] = $this->users();
        $gallery = $this->gallery($administrator);
        app(ContentAssignmentService::class)->assign($administrator, $editor, 'gallery', $gallery->getKey());

        $this->assertTrue(Gate::forUser($editor)->allows('view', $gallery));
        $this->assertTrue(Gate::forUser($editor)->allows('update', $gallery));
        $this->assertTrue(Gate::forUser($editor)->allows('submitForReview', $gallery));
    }

    public function test_cancelled_assignment_removes_access_but_not_creator_access(): void
    {
        ['administrator' => $administrator, 'editor' => $editor] = $this->users();
        $assignedGallery = $this->gallery($administrator);
        $ownedGallery = $this->gallery($editor);
        $assignments = app(ContentAssignmentService::class);
        $assignedAssignment = $assignments->assign($administrator, $editor, 'gallery', $assignedGallery->getKey());
        $ownedAssignment = $assignments->assign($administrator, $editor, 'gallery', $ownedGallery->getKey());

        $assignments->cancel($administrator, $assignedAssignment);
        $assignments->cancel($administrator, $ownedAssignment);

        $this->assertFalse(Gate::forUser($editor)->allows('view', $assignedGallery));
        $this->assertTrue(Gate::forUser($editor)->allows('view', $ownedGallery));
    }

    public function test_editor_cannot_access_another_editors_gallery_without_assignment(): void
    {
        ['superAdmin' => $superAdmin, 'editor' => $editor, 'roles' => $roles] = $this->users();
        $otherEditor = User::factory()->create();
        app(RoleAssignmentService::class)->assign($superAdmin, $otherEditor, $roles[Role::EDITOR]);
        $gallery = $this->gallery($otherEditor);

        $this->assertFalse(Gate::forUser($editor)->allows('view', $gallery));
        $this->assertFalse(Gate::forUser($editor)->allows('update', $gallery));
    }

    public function test_editor_cannot_publish_request_revision_archive_or_reopen(): void
    {
        ['editor' => $editor] = $this->users();
        $draft = $this->gallery($editor);
        $this->revision($editor, $draft, PublicationStatus::Draft);
        $pending = $this->gallery($editor, PublicationStatus::PendingReview);
        $this->revision($editor, $pending, PublicationStatus::PendingReview);
        $published = $this->gallery($editor, PublicationStatus::Published);
        $archived = $this->gallery($editor, PublicationStatus::Archived);

        $this->assertFalse(Gate::forUser($editor)->allows('publish', $draft));
        $this->assertFalse(Gate::forUser($editor)->allows('requestRevision', $pending));
        $this->assertFalse(Gate::forUser($editor)->allows('archive', $published));
        $this->assertFalse(Gate::forUser($editor)->allows('reopen', $archived));
    }

    public function test_inactive_editor_with_active_assignment_is_denied(): void
    {
        ['administrator' => $administrator, 'editor' => $editor] = $this->users();
        $gallery = $this->gallery($administrator);
        $assignment = app(ContentAssignmentService::class)->assign($administrator, $editor, 'gallery', $gallery->getKey());
        $editor->is_active = false;
        $editor->save();

        $this->assertSame('active', $assignment->fresh()->status);
        $this->assertFalse(Gate::forUser($editor)->allows('view', $gallery));
        $this->assertFalse(Gate::forUser($editor)->allows('update', $gallery));
    }

    public function test_administrator_with_editor_role_does_not_receive_super_admin_access(): void
    {
        ['superAdmin' => $superAdmin, 'editor' => $editor, 'roles' => $roles] = $this->users();
        $administratorEditor = User::factory()->create();
        $roleAssignments = app(RoleAssignmentService::class);
        $roleAssignments->assign($superAdmin, $administratorEditor, $roles[Role::ADMINISTRATOR]);
        $roleAssignments->assign($superAdmin, $administratorEditor, $roles[Role::EDITOR]);
        $gallery = $this->gallery($editor);
        $this->revision($editor, $gallery, PublicationStatus::Draft);

        $this->assertFalse(Gate::forUser($administratorEditor)->allows('publish', $gallery));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('publish', $gallery));
    }

    /**
     * @param  array<string, Role>  $roles
     * @return array{superAdmin: User, administrator: User, editor: User, roles: array<string, Role>}
     */
    private function users(): array
    {
        $roles = [];
        foreach ([
            Role::SUPER_ADMIN => 'Super Admin',
            Role::ADMINISTRATOR => 'Administrator',
            Role::EDITOR => 'Editor',
        ] as $slug => $name) {
            $roles[$slug] = Role::query()->create(['slug' => $slug, 'name' => $name]);
        }

        $superAdmin = User::factory()->create();
        UserRole::bootstrapFirstSuperAdmin($superAdmin, $roles[Role::SUPER_ADMIN]);

        $administrator = User::factory()->create();
        $editor = User::factory()->create();
        $roleAssignments = app(RoleAssignmentService::class);
        $roleAssignments->assign($superAdmin, $administrator, $roles[Role::ADMINISTRATOR]);
        $roleAssignments->assign($superAdmin, $editor, $roles[Role::EDITOR]);

        return compact('superAdmin', 'administrator', 'editor', 'roles');
    }

    private function gallery(User $manager, PublicationStatus $status = PublicationStatus::Draft): Gallery
    {
        $gallery = new Gallery(['title' => 'Galeri uji', 'description' => 'Konten pengujian', 'sort_order' => 0]);
        $gallery->manager_id = $manager->getKey();
        $gallery->status = $status;
        $gallery->save();

        return $gallery;
    }

    private function revision(User $creator, Gallery $gallery, PublicationStatus $status): ContentRevision
    {
        $revision = new ContentRevision([
            'content_type' => 'gallery',
            'content_id' => $gallery->getKey(),
            'revision_number' => 1,
            'snapshot' => ['title' => $gallery->title, 'items' => []],
        ]);
        $revision->created_by = $creator->getKey();
        $revision->status = $status;
        $revision->save();

        return $revision;
    }

    private function assertGalleryAbilities(User $user, Gallery $gallery, bool $expected): void
    {
        $this->assertSame($expected, Gate::forUser($user)->allows('viewAny', Gallery::class));
        $this->assertSame($expected, Gate::forUser($user)->allows('create', Gallery::class));

        foreach ([
            'view',
            'update',
            'submitForReview',
            'review',
            'publish',
            'requestRevision',
            'archive',
            'reopen',
        ] as $ability) {
            $this->assertSame($expected, Gate::forUser($user)->allows($ability, $gallery), $ability);
        }
    }
}
