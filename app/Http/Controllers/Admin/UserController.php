<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use LogicException;

class UserController extends Controller
{
    public function __construct(
        private readonly UserManagementService $userManagementService,
    ) {
    }

    public function index(): View
    {
        $users = User::query()
            ->with('roles')
            ->orderBy('name')
            ->paginate(15);

        return view('admin.users.index', compact('users'));
    }

    public function create(): View
    {
        $roles = Role::query()
            ->whereIn('slug', Role::SLUGS)
            ->orderBy('id')
            ->get();

        return view('admin.users.create', compact('roles'));
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $roles = $data['roles'];

        unset($data['roles'], $data['password_confirmation']);

        $this->userManagementService->create(
            $request->user(),
            $data,
            $roles,
        );

        return redirect()
            ->route('admin.users.index')
            ->with('status', 'Akun berhasil dibuat.');
    }

    public function edit(User $user): View
    {
        $user->load('roles');

        $roles = Role::query()
            ->whereIn('slug', Role::SLUGS)
            ->orderBy('id')
            ->get();

        return view('admin.users.edit', compact('user', 'roles'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        $roles = $data['roles'];

        unset($data['roles'], $data['password_confirmation']);

        $this->userManagementService->update(
            $request->user(),
            $user,
            $data,
            $roles,
        );

        return redirect()
            ->route('admin.users.index')
            ->with('status', 'Akun berhasil diperbarui.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        try {
            $updatedUser = $this->userManagementService->setActive(
                $request->user(),
                $user,
                ! (bool) $user->is_active,
            );
        } catch (LogicException) {
            return back()->withErrors([
                'status' => 'Status akun tidak dapat diubah karena aturan perlindungan Super Admin.',
            ]);
        }

        return back()->with(
            'status',
            $updatedUser->is_active
                ? 'Akun berhasil diaktifkan.'
                : 'Akun berhasil dinonaktifkan.',
        );
    }
}