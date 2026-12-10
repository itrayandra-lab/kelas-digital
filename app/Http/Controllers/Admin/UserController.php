<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseCategory;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /** Roles the user form may give. Super-Admin is set up on the server only, never through the form. */
    private const ASSIGNABLE_ROLES = ['student', 'mentor', 'pakar', 'event-staff', 'content-manager', 'admin'];

    /**
     * Display a listing of users.
     */
    public function index(Request $request)
    {
        $query = User::with('roles')
            ->whereDoesntHave('roles', function ($query) {
                $query->where('name', 'Super-Admin');
            });

        // Add search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%");
            });
        }

        // ?role=mentor or ?role=pakar,mentor lists only those accounts.
        $role = is_string($request->role) ? $request->role : '';
        $roles = array_intersect(explode(',', $role), self::ASSIGNABLE_ROLES);
        $query->when($roles, fn ($q) => $q->role($roles));

        $users = $query->with('supervisor:id,name', 'schools:id,name')->latest()->paginate(20)->withQueryString();

        return view('admin.users.index', compact('users', 'role'));
    }

    /**
     * Show the form for creating a new user.
     */
    public function create()
    {
        $roles = Role::whereIn('name', self::ASSIGNABLE_ROLES)->get();

        return view('admin.users.create', compact('roles') + $this->staffOptions());
    }

    /**
     * Store a newly created user in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:20|unique:users|regex:/^[a-zA-Z0-9_-]+$/',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'role' => ['required', Rule::in(self::ASSIGNABLE_ROLES)],
        ] + $this->staffRules());

        $user = User::create([
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        // Assign role using Spatie
        $user->assignRole($request->role);
        $this->saveStaffScope($user, $request);

        return redirect()->route('admin.users.index')->with('success', 'User created successfully.');
    }

    /**
     * Display the specified user.
     */
    public function show(string $id)
    {
        $user = User::with('roles')->findOrFail($id);

        return view('admin.users.show', compact('user'));
    }

    /**
     * Show the form for editing the specified user.
     */
    public function edit(string $id)
    {
        $user = User::with('roles')->findOrFail($id);

        // Prevent editing Super Admin users
        if ($user->hasRole('Super-Admin')) {
            return redirect()->route('admin.users.index')->with('error', 'Super Admin users cannot be edited.');
        }

        $roles = Role::whereIn('name', self::ASSIGNABLE_ROLES)->get();

        return view('admin.users.edit', compact('user', 'roles') + $this->staffOptions());
    }

    /**
     * Update the specified user in storage.
     */
    public function update(Request $request, string $id)
    {
        $user = User::findOrFail($id);

        // Prevent updating Super Admin users
        if ($user->hasRole('Super-Admin')) {
            return redirect()->route('admin.users.index')->with('error', 'Super Admin users cannot be updated.');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:20|unique:users,username,'.$user->id.'|regex:/^[a-zA-Z0-9_-]+$/',
            'email' => 'required|string|email|max:255|unique:users,email,'.$user->id,
            'role' => ['required', Rule::in(self::ASSIGNABLE_ROLES)],
            'password' => 'nullable|string|min:8|confirmed',
        ] + $this->staffRules($user));

        $data = [
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
        ];

        // Only update password if provided
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        // Nobody changes their own role, so an admin can't promote or lock themselves.
        if ($user->is(auth()->user()) && ! $user->hasRole($request->role)) {
            return back()->withInput()->with('error', 'Kamu tidak bisa mengubah role akunmu sendiri.');
        }

        $user->update($data);
        $user->syncRoles([$request->role]);
        $this->saveStaffScope($user, $request);

        return redirect()->route('admin.users.index')->with('success', 'User updated successfully.');
    }

    /**
     * Remove the specified user from storage.
     */
    public function destroy(string $id)
    {
        $user = User::findOrFail($id);

        // Prevent deleting Super Admin users
        if ($user->hasRole('Super-Admin')) {
            return redirect()->back()->with('error', 'Super Admin users cannot be deleted.');
        }

        // Prevent deleting the current admin user
        if ($user->id == auth()->id()) {
            return redirect()->back()->with('error', 'You cannot delete yourself.');
        }

        // Remove all roles before deleting user
        $user->syncRoles([]);
        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'User deleted successfully.');
    }

    /** Schools to give a pakar, and pakars to put a mentor under. */
    private function staffOptions(): array
    {
        return [
            'schools' => CourseCategory::roots()->orderBy('name')->get(),
            'pakars' => User::role('pakar')->orderBy('name')->get(['id', 'name']),
        ];
    }

    private function staffRules(?User $user = null): array
    {
        return [
            'schools' => ['exclude_unless:role,pakar', 'required', 'array'],
            'schools.*' => [Rule::exists('course_categories', 'id')->whereNull('parent_id')],
            'supervisor_id' => ['exclude_unless:role,mentor', 'required', Rule::in(User::role('pakar')->whereKeyNot($user?->id)->pluck('id'))],
        ];
    }

    /** A pakar keeps their schools, a mentor their pakar; any other role has neither. */
    private function saveStaffScope(User $user, Request $request): void
    {
        $user->schools()->sync($request->role === 'pakar' ? $request->input('schools', []) : []);
        $user->update(['supervisor_id' => $request->role === 'mentor' ? $request->integer('supervisor_id') : null]);
    }
}
