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
    private const ASSIGNABLE_ROLES = ['student', 'mentor', 'pakar', 'penulis', 'event-staff', 'content-manager', 'admin'];

    /** People shown on the site who may not log in yet: their email and password can be filled in later. */
    private const NO_LOGIN_YET_ROLES = ['pakar', 'mentor', 'penulis'];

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
        if ($role === 'pakar,mentor' && ! $request->filled('search')) {
            return view('admin.users.index', ['role' => $role] + $this->teams());
        }
        $roles = array_intersect(explode(',', $role), self::ASSIGNABLE_ROLES);
        // Whoever writes articles is listed under Penulis too, whatever their role.
        $query->when($roles, fn ($q) => $q->where(fn ($q) => $q->role($roles)->when(in_array('penulis', $roles, true), fn ($q) => $q->orHas('articles'))));

        $users = $query->with('supervisor:id,name', 'schools:id,name', 'expertProfile:id,user_id')->withCount('articles')->latest()->paginate(20)->withQueryString();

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
        // Making a staff account hands out access, which takes "assign roles", not only "create users".
        if ($request->input('role') !== 'student') {
            $this->authorize('assign roles');
        }
        $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:20|unique:users|regex:/^[a-zA-Z0-9_-]+$/',
            'email' => [$this->loginRequired($request), 'nullable', 'string', 'email', 'max:255', 'unique:users'],
            'password' => [$this->loginRequired($request), 'nullable', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in(self::ASSIGNABLE_ROLES)],
        ] + $this->staffRules());

        $user = User::create([
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
            'password' => $request->filled('password') ? Hash::make($request->password) : null,
        ]);

        $user->assignRole($request->role);
        $warning = $this->saveStaffScope($user, $request);

        return redirect()->route('admin.users.index', ['role' => $request->role])->with('success', "{$user->name} ditambahkan.")->with('error', $warning);
    }

    /**
     * Display the specified user.
     */
    public function show(string $id)
    {
        $user = User::with(['roles', 'enrollments.course:id,title'])->findOrFail($id);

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
            return redirect()->route('admin.users.index')->with('error', 'Akun Super Admin tidak bisa diubah dari sini.');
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
            return redirect()->route('admin.users.index')->with('error', 'Akun Super Admin tidak bisa diubah dari sini.');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:20|unique:users,username,'.$user->id.'|regex:/^[a-zA-Z0-9_-]+$/',
            'email' => [$this->loginRequired($request), 'nullable', 'string', 'email', 'max:255', 'unique:users,email,'.$user->id],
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
        if (! $user->hasRole($request->role)) {
            $this->authorize('assign roles');
        }

        $user->update($data);
        $user->syncRoles([$request->role]);
        $warning = $this->saveStaffScope($user, $request);

        return redirect()->route('admin.users.index', ['role' => $request->role])->with('success', "{$user->name} disimpan.")->with('error', $warning);
    }

    /**
     * Remove the specified user from storage.
     */
    public function destroy(string $id)
    {
        $user = User::findOrFail($id);

        // Prevent deleting Super Admin users
        if ($user->hasRole('Super-Admin')) {
            return redirect()->back()->with('error', 'Akun Super Admin tidak bisa dihapus.');
        }

        // Prevent deleting the current admin user
        if ($user->id == auth()->id()) {
            return redirect()->back()->with('error', 'Kamu tidak bisa menghapus akunmu sendiri.');
        }

        if ($user->expertProfile?->courses()->exists()) {
            return back()->with('error', "{$user->name} masih tercatat sebagai pengajar kelas. Ganti pengajarnya di kelas itu dulu.");
        }

        // Remove all roles before deleting user
        $role = $user->roles->first()?->name;
        $user->syncRoles([]);
        $user->delete();

        return redirect()->route('admin.users.index', array_filter(['role' => User::roleGroup($role)]))->with('success', "Akun {$user->name} dihapus.");
    }

    /** The Pakar & Mentor tab: each school with its pakars, every mentor under their pakar. */
    private function teams(): array
    {
        // shortcut: every pakar and mentor on one page; fine for a few hundred, paginate per school past that.
        $pakars = User::role('pakar')->withCount('articles')->orderBy('name')
            ->with(['schools:id', 'expertProfile:id,user_id', 'mentors' => fn ($q) => $q->withCount('articles')->orderBy('name')])->get();

        return [
            'groups' => CourseCategory::roots()->orderBy('name')->get(['id', 'name'])
                ->map(fn ($school) => ['name' => $school->name, 'pakars' => $pakars->filter(fn ($p) => $p->schools->contains('id', $school->id))])
                ->push(['name' => 'Pakar umum', 'pakars' => $pakars->filter(fn ($p) => $p->schools->isEmpty())]),
            // Mentors no class can use yet: without a pakar, or under someone who is no longer one.
            'loneMentors' => User::role('mentor')->withCount('articles')->whereDoesntHave('supervisor', fn ($q) => $q->role('pakar'))->orderBy('name')->get(),
        ];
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
            'schools' => ['exclude_unless:role,pakar', 'nullable', 'array'],
            'schools.*' => [Rule::exists('course_categories', 'id')->whereNull('parent_id')],
            'supervisor_id' => ['exclude_unless:role,mentor', 'required', Rule::in(User::role('pakar')->whereKeyNot($user?->id)->pluck('id'))],
            'order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'website_schools' => ['nullable', 'array'],
            'website_schools.*' => [Rule::exists('course_categories', 'id')->whereNull('parent_id')],
        ];
    }

    /** Email and password are needed to log in; pakar, mentor and penulis accounts may get them later. */
    private function loginRequired(Request $request)
    {
        return Rule::requiredIf(! in_array($request->role, self::NO_LOGIN_YET_ROLES, true));
    }

    /**
     * A pakar keeps their schools, a mentor their pakar; any other role has neither. Staff can also be shown on the
     * site as a teacher (their expert profile). Returns a warning when the profile has to stay.
     */
    private function saveStaffScope(User $user, Request $request): ?string
    {
        $user->schools()->sync($request->role === 'pakar' ? $request->input('schools', []) : []);
        $user->update(['supervisor_id' => $request->role === 'mentor' ? $request->integer('supervisor_id') : null]);

        $warning = null;
        $profile = $user->expertProfile;
        if (! in_array($request->role, ['student', 'penulis'], true) && $request->boolean('on_website')) {
            $profile ??= $user->expertProfile()->create(['name' => $user->name]);
            $profile->update(['featured' => $request->boolean('featured'), 'order' => $request->integer('order')]);
            $profile->schools()->sync($request->input('website_schools', []));
        } elseif ($profile?->courses()->exists()) {
            $warning = "Profil {$user->name} tetap tampil di website karena masih tercatat sebagai pengajar kelas.";
        } else {
            $profile?->delete();
        }

        return $warning;
    }
}
