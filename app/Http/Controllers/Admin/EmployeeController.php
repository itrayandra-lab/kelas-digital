<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\User;
use App\Support\EmployeeSheet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

    /** Search results for the manual-create picker: every user of every role, by name, username, or email. Linked users are flagged so the form can disable them. */
    public function userOptions(Request $request)
    {
        $term = trim((string) $request->input('q', ''));
        if ($term === '' && ! $request->filled('user_id')) {
            return response()->json(['users' => []]);
        }

        $users = User::query()
            ->when($request->filled('user_id'), fn ($q) => $q->whereKey($request->input('user_id')), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$term}%")
                ->orWhere('username', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")))
            ->withExists('employee')
            ->orderBy('employee_exists')->orderBy('name')->limit(20)->get(['id', 'name', 'username', 'email']);

        return response()->json(['users' => $users]);
    }

    /** Creates one employee manually by linking it to an existing account; no new login is made. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id', 'unique:employees,user_id'],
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
}
