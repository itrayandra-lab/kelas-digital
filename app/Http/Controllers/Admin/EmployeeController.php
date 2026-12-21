<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\User;
use App\Support\EmployeeSheet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/** Data Karyawan: the HR list employees pick their name from on /karyawan. */
class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->only(['q', 'company', 'status']);
        $employees = Employee::query()
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('code', $term)))
            ->when($filters['company'] ?? null, fn ($q, $company) => $q->where('company', $company))
            ->when(($filters['status'] ?? null) === 'sudah', fn ($q) => $q->whereNotNull('user_id'))
            ->when(($filters['status'] ?? null) === 'belum', fn ($q) => $q->whereNull('user_id'))
            ->orderBy('name')->paginate(50)->withQueryString();

        return view('admin.employees.index', [
            'employees' => $employees,
            'filters' => $filters,
            'companies' => Employee::whereNotNull('company')->distinct()->orderBy('company')->pluck('company'),
            'counts' => ['all' => Employee::count(), 'claimed' => Employee::whereNotNull('user_id')->count()],
            'selectedUser' => $request->old('user_id') ? User::find($request->old('user_id')) : null,
        ]);
    }

    /** Search results for the user pickers: every user of every role, by name, username, or email. For an employee, likely matches (same email, username = ID, same name) come first with a reason. Linked users are flagged so the form can disable them. */
    public function userOptions(Request $request)
    {
        $term = trim((string) $request->input('q', ''));
        $employee = $request->filled('employee_id') ? Employee::find($request->input('employee_id')) : null;
        if ($term === '' && ! $employee && ! $request->filled('user_id')) {
            return response()->json(['users' => []]);
        }

        $suggestionFor = function (User $user) use ($employee) {
            if (! $employee) {
                return null;
            }
            if ($employee->email && strcasecmp($user->email, $employee->email) === 0) {
                return 'Email sama';
            }
            if ($user->username === $employee->code) {
                return 'Username = ID karyawan';
            }
            $norm = fn ($s) => preg_replace('/\s+/', ' ', mb_strtolower(trim((string) $s)));

            return $norm($user->name) === $norm($employee->name) ? 'Nama sama' : null;
        };

        $suggestions = collect();
        if ($employee) {
            $suggestions = User::withoutRole('Super-Admin')
                ->where(fn ($w) => $w
                    ->where('email', $employee->email)
                    ->orWhere('username', $employee->code)
                    ->orWhereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($employee->name))]))
                ->withExists('employee')->orderBy('name')->limit(20)->get(['id', 'name', 'username', 'email'])
                ->map(fn ($u) => $u->forceFill(['suggestion' => $suggestionFor($u)]));
        }

        $results = User::withoutRole('Super-Admin')
            ->when($request->filled('user_id'), fn ($q) => $q->whereKey($request->input('user_id')), fn ($q) => $q->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$term}%")
                ->orWhere('username', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%"))))
            ->withExists('employee')
            ->orderBy('employee_exists')->orderBy('name')->limit(20)->get(['id', 'name', 'username', 'email'])
            ->map(fn ($u) => $u->forceFill(['suggestion' => $suggestionFor($u)]));

        $users = $suggestions->concat($results)->unique('id')->take(20)->values();

        return response()->json(['users' => $users]);
    }

    /** Connects an unclaimed employee row to an existing account: fills user_id/claimed_at and enrolls the user. Optionally aligns the HR email to the account email so SSO finds this row. */
    public function link(Request $request, Employee $employee)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id', Rule::unique('employees', 'user_id')->ignore($employee->id), $this->notSuperAdmin()],
            'sync_email' => ['nullable', 'boolean'],
        ], [
            'user_id.required' => 'Pilih user yang akan dihubungkan dulu.',
            'user_id.unique' => 'User ini sudah terhubung ke data karyawan lain.',
        ]);

        DB::transaction(function () use ($data, $employee) {
            $employee = Employee::whereKey($employee->id)->lockForUpdate()->firstOrFail();
            if ($employee->user_id) {
                throw ValidationException::withMessages(['user_id' => 'Karyawan ini sudah terhubung ke user.']);
            }
            $user = User::whereKey($data['user_id'])->lockForUpdate()->firstOrFail();

            $employee->update([
                'user_id' => $user->id,
                'claimed_at' => now(),
                'email' => ! empty($data['sync_email']) ? $user->email : $employee->email,
            ]);
        });
        $employee->refresh();
        Employee::enroll([$employee->user_id]);

        return back()->with('success', "Karyawan {$employee->name} terhubung ke user {$employee->user->username}.");
    }

    /** Creates one employee manually by linking it to an existing account; no new login is made. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id', 'unique:employees,user_id', $this->notSuperAdmin()],
            'code' => ['required', 'string', 'max:255', 'unique:employees,code'],
            'company' => ['nullable', 'string', 'max:255'],
            'division' => ['nullable', 'string', 'max:255'],
        ], [
            'user_id.required' => 'Pilih user yang sudah ada dulu.',
            'user_id.unique' => 'User ini sudah terhubung ke data karyawan lain.',
            'code.unique' => 'ID karyawan ini sudah ada.',
        ]);

        $employee = DB::transaction(function () use ($data) {
            $user = User::whereKey($data['user_id'])->lockForUpdate()->first();
            abort_if(! $user, 422, 'User tidak ditemukan.');

            return Employee::create([
                'code' => $data['code'],
                'name' => $user->name,
                'email' => $user->email,
                'company' => $data['company'] ?? null,
                'division' => $data['division'] ?? null,
                'user_id' => $user->id,
                'claimed_at' => now(),
            ]);
        });

        Employee::enroll([$employee->user_id]);

        return back()->with('success', "Karyawan {$employee->name} dibuat dan terhubung ke user {$employee->user->username}. Akun yang ada langsung bisa dipakai.");
    }

    /** Adds new employees and updates the rest by employee ID. Rows not marked Aktif are skipped; nobody is deleted. */
    public function import(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:xlsx,csv,txt|max:2048'], [
            'file.required' => 'Pilih file Excel dulu.',
            'file.mimes' => 'File harus Excel (.xlsx) atau .csv.',
            'file.max' => 'File paling besar 2 MB.',
        ]);
        $file = $request->file('file');

        try {
            $rows = EmployeeSheet::read($file->getRealPath(), $file->getClientOriginalExtension());
        } catch (RuntimeException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        $rows = array_filter($rows, fn ($r) => ! $r['status'] || strcasecmp($r['status'], 'aktif') === 0);
        $existing = Employee::pluck('id', 'code');
        DB::transaction(function () use ($rows) {
            foreach ($rows as $r) {
                Employee::updateOrCreate(['code' => $r['code']], collect($r)->only(['name', 'email', 'company', 'division'])->all());
            }
        });
        $new = collect($rows)->reject(fn ($r) => $existing->has($r['code']))->count();

        return back()->with('success', count($rows).' karyawan aktif dibaca: '.$new.' baru, '.(count($rows) - $new).' diperbarui.');
    }

    /** Frees a name claimed by the wrong person, so the right one can sign up. The account itself stays. */
    public function release(Employee $employee)
    {
        $employee->update(['user_id' => null, 'claimed_at' => null]);

        return back()->with('success', "{$employee->name} bisa mendaftar ulang lewat halaman karyawan.");
    }

    /** The Super-Admin account is never linked to an employee row: a link decides whose account an SSO sign-in opens. */
    private function notSuperAdmin(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) {
            if (User::role('Super-Admin')->whereKey($value)->exists()) {
                $fail('Akun Super-Admin tidak bisa dihubungkan ke data karyawan.');
            }
        };
    }
}
