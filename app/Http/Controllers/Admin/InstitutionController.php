<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Institution;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Campuses and companies learners come from: rename them, list them on the sign-up form, and merge spellings of one place. */
class InstitutionController extends Controller
{
    public function index(Request $request)
    {
        $type = array_key_exists($request->query('jenis'), Institution::TYPES) ? $request->query('jenis') : null;
        $institutions = Institution::withCount('users')
            ->when($type, fn ($q) => $q->where('type', $type))
            ->when($request->filled('cari'), fn ($q) => $q->where('name', 'like', '%'.$request->query('cari').'%'))
            ->orderByDesc('users_count')->orderBy('name')
            ->paginate(50)->withQueryString();
        $all = Institution::orderBy('name')->get(['id', 'name', 'type']);

        return view('admin.institutions.index', compact('institutions', 'all', 'type'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        Institution::create($data + ['is_listed' => true]);

        return back()->with('success', "{$data['name']} ditambahkan dan langsung muncul sebagai pilihan di form daftar.");
    }

    public function update(Request $request, Institution $institution)
    {
        $institution->update($this->validated($request, $institution) + ['is_listed' => $request->boolean('is_listed')]);

        return back()->with('success', "{$institution->name} disimpan.");
    }

    /** Moves everyone from one spelling to the other and removes the first. */
    public function merge(Request $request)
    {
        $data = $request->validate([
            'from' => 'required|exists:institutions,id',
            'into' => 'required|different:from|exists:institutions,id',
        ], ['into.different' => 'Pilih dua nama yang berbeda.']);

        $from = Institution::findOrFail($data['from']);
        $into = Institution::findOrFail($data['into']);
        DB::transaction(function () use ($from, $into) {
            $moved = $from->users()->update(['institution_id' => $into->id]);
            $into->update(['is_listed' => $into->is_listed || $from->is_listed]);
            $from->delete();

            session()->flash('success', "{$from->name} digabung ke {$into->name}. {$moved} peserta dipindahkan.");
        });

        return back();
    }

    private function validated(Request $request, ?Institution $institution = null): array
    {
        $request->merge(['name' => Str::squish((string) $request->input('name'))]);

        return $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('institutions')->ignore($institution)],
            'type' => ['required', Rule::in(array_keys(Institution::TYPES))],
        ], ['name.unique' => 'Nama ini sudah ada. Kalau sama tempatnya, pakai Gabungkan.']);
    }
}
