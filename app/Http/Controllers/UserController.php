<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Allows administrators to create, edit, reset passwords for, and deactivate staff accounts.
 */
class UserController extends Controller
{
    /**
     * List all administrator and teacher accounts.
     */
    public function index(): View
    {
        $users = User::query()
            ->orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();

        return view('teachers.index', [
            'users' => $users,
        ]);
    }

    /**
     * Show the form to add a new teacher or administrator account.
     */
    public function create(): View
    {
        return view('teachers.create');
    }

    /**
     * Store a newly created staff account.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in([User::ROLE_TEACHER, User::ROLE_ADMIN])],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'is_active' => true,
            'password' => $validated['password'],
            'email_verified_at' => now(),
        ]);

        return redirect()
            ->route('teachers.index')
            ->with('success', sprintf('Account created for %s (%s).', $user->name, ucfirst($user->role)));
    }

    /**
     * Show the form to edit a staff account or reset their password.
     */
    public function edit(User $teacher): View
    {
        return view('teachers.edit', [
            'user' => $teacher,
        ]);
    }

    /**
     * Update a staff account's profile, role, active state, and optional password reset.
     */
    public function update(Request $request, User $teacher): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($teacher->id)],
            'role' => ['required', Rule::in([User::ROLE_TEACHER, User::ROLE_ADMIN])],
            'is_active' => ['nullable', 'boolean'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ]);

        $isSelf = $request->user()->id === $teacher->id;
        $newIsActive = $request->boolean('is_active');
        $newRole = $validated['role'];

        if ($isSelf && ! $newIsActive) {
            return back()
                ->withErrors(['is_active' => 'You cannot deactivate your own account.'])
                ->withInput();
        }

        if ($isSelf && $newRole !== User::ROLE_ADMIN) {
            return back()
                ->withErrors(['role' => 'You cannot remove your own administrator role.'])
                ->withInput();
        }

        $teacher->name = $validated['name'];
        $teacher->email = $validated['email'];
        $teacher->role = $newRole;
        $teacher->is_active = $newIsActive;

        if (! empty($validated['password'])) {
            $teacher->password = $validated['password'];
        }

        $teacher->save();

        return redirect()
            ->route('teachers.index')
            ->with('success', sprintf('Updated account for %s.', $teacher->name));
    }

    /**
     * Quickly activate or deactivate a staff account.
     */
    public function toggleStatus(Request $request, User $teacher): RedirectResponse
    {
        if ($request->user()->id === $teacher->id) {
            return redirect()
                ->route('teachers.index')
                ->with('error', 'You cannot deactivate your own account.');
        }

        $teacher->is_active = ! $teacher->is_active;
        $teacher->save();

        $state = $teacher->is_active ? 'activated' : 'deactivated';

        return redirect()
            ->route('teachers.index')
            ->with('success', sprintf('Account for %s has been %s.', $teacher->name, $state));
    }
}
