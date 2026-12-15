<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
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
        ]);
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
