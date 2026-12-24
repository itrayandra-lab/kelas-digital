<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseCategory;
use App\Models\Institution;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /** Roles the user form may give. Super-Admin is set up on the server only, never through the form. */
    private const ASSIGNABLE_ROLES = ['student', 'mentor', 'pakar', 'penulis', 'event-staff', 'content-manager', 'admin'];

    /** A learner's classes and assessments with the school and program each class sits in. */
    private const ENROLLED_COURSES = ['enrollments.course:id,title,slug,is_assessment,course_category_id', 'enrollments.course.category:id,name,parent_id', 'enrollments.course.category.parent:id,name'];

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

        // ?role=mentor or ?role=penulis,content-manager lists only those accounts.
        $role = is_string($request->role) ? $request->role : '';
        $roles = array_intersect(explode(',', $role), self::ASSIGNABLE_ROLES);
        // Whoever writes articles is listed under Penulis too, whatever their role.
        $query->when($roles, fn ($q) => $q->where(fn ($q) => $q->role($roles)->when(in_array('penulis', $roles, true), fn ($q) => $q->orHas('articles'))));

        // The mentor list can be narrowed to one pakar's team (the pakar list links to it).
        $pakar = $role === 'mentor' && $request->filled('pakar') ? User::role('pakar')->find($request->integer('pakar')) : null;
        $query->when($pakar, fn ($q) => $q->where('supervisor_id', $pakar->id));

        // Learners can be narrowed to those in a class or in an assessment, and the list shows which ones.
        $joined = $role === 'student' && in_array($request->query('ikut'), ['kelas', 'assessment'], true) ? $request->query('ikut') : '';
        // ... or to one school or program (its classes and sub programs included).
        $place = $role === 'student' && $request->filled('sekolah') ? CourseCategory::find($request->integer('sekolah')) : null;
        // ... or to one campus or company.
        $institution = $role === 'student' && $request->filled('institusi') ? Institution::find($request->integer('institusi')) : null;
        $query->when($institution, fn ($q) => $q->where('institution_id', $institution->id));
        $query->when($joined, fn ($q) => $q->whereHas('enrollments.course', fn ($c) => $c->where('is_assessment', $joined === 'assessment')))
            ->when($place, fn ($q) => $q->whereHas('enrollments.course', fn ($c) => $c->whereIn('course_category_id', CourseCategory::withChildrenIds([$place->id]))))
            ->when($role === 'student', fn ($q) => $q->with([...self::ENROLLED_COURSES, 'institution:id,name']));

        $users = $query->with('supervisor:id,name', 'supervisor.schools:id,name', 'schools:id,name', 'expertProfile:id,user_id')
            ->withCount(['articles', 'mentors'])
            ->when(in_array($role, ['pakar', 'mentor'], true), fn ($q) => $q->orderBy('name'), fn ($q) => $q->latest())
            ->paginate(20)->withQueryString();

        $schools = $role === 'student' ? CourseCategory::roots()->with('children:id,name,parent_id')->orderBy('name')->get(['id', 'name']) : collect();
        $institutions = $role === 'student' ? Institution::has('users')->orderBy('type')->orderBy('name')->get(['id', 'name', 'type']) : collect();

        return view('admin.users.index', compact('users', 'role', 'pakar', 'joined', 'place', 'schools', 'institution', 'institutions'));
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
        if ($request->input('roles') !== ['student']) {
            $this->authorize('assign roles');
        }
        $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:20|unique:users|regex:/^[a-zA-Z0-9_-]+$/',
            'email' => [$this->loginRequired($request), 'nullable', 'string', 'email', 'max:255', 'unique:users'],
            'password' => [$this->loginRequired($request), 'nullable', 'string', 'min:8', 'confirmed'],
        ] + $this->roleRules() + $this->staffRules($request));

        $user = User::create([
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
            'password' => $request->filled('password') ? Hash::make($request->password) : null,
        ]);

        $user->syncRoles($request->input('roles'));
        $warning = $this->saveStaffScope($user, $request);

        return redirect()->route('admin.users.index', array_filter(['role' => User::roleGroup($user->mainRole())]))->with('success', "{$user->name} ditambahkan.")->with('error', $warning);
    }

    /**
     * Display the specified user.
     */
    public function show(string $id)
    {
        $user = User::with(['roles', ...self::ENROLLED_COURSES])->findOrFail($id);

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
            'password' => 'nullable|string|min:8|confirmed',
        ] + $this->roleRules() + $this->staffRules($request, $user));

        $data = [
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
        ];

        // Only update password if provided
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        // Nobody changes their own roles, so an admin can't promote or lock themselves.
        $changed = collect($request->input('roles'))->sort()->values()->all() !== $user->getRoleNames()->sort()->values()->all();
        if ($changed && $user->is(auth()->user())) {
            return back()->withInput()->with('error', 'Kamu tidak bisa mengubah role akunmu sendiri.');
        }
        if ($changed) {
            $this->authorize('assign roles');
        }

        $user->update($data);
        $user->syncRoles($request->input('roles'));
        $warning = $this->saveStaffScope($user, $request);

        return redirect()->route('admin.users.index', array_filter(['role' => User::roleGroup($user->mainRole())]))->with('success', "{$user->name} disimpan.")->with('error', $warning);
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
        $role = $user->mainRole();
        $user->syncRoles([]);
        $user->delete();

        return redirect()->route('admin.users.index', array_filter(['role' => User::roleGroup($role)]))->with('success', "Akun {$user->name} dihapus.");
    }

    /** Schools to give a pakar, and pakars to put a mentor under. */
    private function staffOptions(): array
    {
        return [
            'schools' => CourseCategory::roots()->orderBy('name')->get(),
            'pakars' => User::role('pakar')->orderBy('name')->get(['id', 'name']),
        ];
    }

    /** One account may hold several roles, e.g. an employee who writes articles and still takes assessments. */
    private function roleRules(): array
    {
        return ['roles' => ['required', 'array'], 'roles.*' => ['distinct', Rule::in(self::ASSIGNABLE_ROLES)]];
    }

    private function hasPicked(Request $request, string $role): bool
    {
        return in_array($role, (array) $request->input('roles'), true);
    }

    private function staffRules(Request $request, ?User $user = null): array
    {
        return [
            'schools' => [Rule::excludeIf(! $this->hasPicked($request, 'pakar')), 'nullable', 'array'],
            'schools.*' => [Rule::exists('course_categories', 'id')->whereNull('parent_id')],
            'supervisor_id' => [Rule::excludeIf(! $this->hasPicked($request, 'mentor')), 'required', Rule::in(User::role('pakar')->whereKeyNot($user?->id)->pluck('id'))],
            'order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'website_schools' => ['nullable', 'array'],
            'website_schools.*' => [Rule::exists('course_categories', 'id')->whereNull('parent_id')],
        ];
    }

    /** Email and password are needed to log in; an account that is only pakar, mentor or penulis may get them later. */
    private function loginRequired(Request $request)
    {
        return Rule::requiredIf(array_diff((array) $request->input('roles'), self::NO_LOGIN_YET_ROLES) !== []);
    }

    /**
     * A pakar keeps their schools, a mentor their pakar; any other role has neither. Staff can also be shown on the
     * site as a teacher (their expert profile). Returns a warning when the profile has to stay.
     */
    private function saveStaffScope(User $user, Request $request): ?string
    {
        $user->schools()->sync($this->hasPicked($request, 'pakar') ? $request->input('schools', []) : []);
        $user->update(['supervisor_id' => $this->hasPicked($request, 'mentor') ? $request->integer('supervisor_id') : null]);

        $warning = null;
        $profile = $user->expertProfile;
        $teaches = array_diff($request->input('roles'), ['student', 'penulis']) !== [];
        if ($teaches && $request->boolean('on_website')) {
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
