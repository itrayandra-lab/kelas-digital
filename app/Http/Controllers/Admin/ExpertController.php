<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseCategory;
use App\Models\Expert;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Public expert profiles: shown as a class's instructor and on the school and /experts pages. */
class ExpertController extends Controller
{
    public function index()
    {
        $experts = Expert::with(['schools', 'user'])->withCount('courses')->orderByDesc('featured')->orderBy('order')->orderBy('name')->paginate(50);

        return view('admin.experts.index', compact('experts'));
    }

    public function create()
    {
        return view('admin.experts.form', ['expert' => new Expert(['order' => Expert::max('order') + 1])] + $this->options());
    }

    public function store(Request $request)
    {
        $expert = Expert::create($this->data($request));
        $expert->schools()->sync($request->input('schools', []));

        return redirect()->route('admin.experts.index')->with('success', 'Pakar ditambahkan.');
    }

    public function edit(Expert $expert)
    {
        return view('admin.experts.form', ['expert' => $expert->load('schools')] + $this->options($expert));
    }

    public function update(Request $request, Expert $expert)
    {
        $expert->update($this->data($request, $expert));
        $expert->schools()->sync($request->input('schools', []));

        return redirect()->route('admin.experts.index')->with('success', 'Pakar disimpan. Namanya ikut berubah di kelas yang ia ajar.');
    }

    public function destroy(Expert $expert)
    {
        if ($expert->courses()->exists()) {
            return back()->with('error', "{$expert->name} masih tercatat sebagai pengajar kelas. Ganti pengajarnya di kelas itu dulu.");
        }

        $expert->delete();

        return back()->with('success', 'Pakar dihapus.');
    }

    private function data(Request $request, ?Expert $expert = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('experts', 'name')->ignore($expert)],
            'user_id' => ['nullable', Rule::in($this->linkableUsers($expert)->pluck('id')), Rule::unique('experts', 'user_id')->ignore($expert)],
            'schools' => ['nullable', 'array'],
            'schools.*' => [Rule::exists('course_categories', 'id')->whereNull('parent_id')],
            'order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], ['name.unique' => 'Pakar dengan nama ini sudah ada.', 'user_id.unique' => 'Akun ini sudah terhubung ke profil pakar lain.']);

        return [
            'name' => trim($data['name']),
            'user_id' => $data['user_id'] ?? null,
            'featured' => $request->boolean('featured'),
            'order' => (int) ($data['order'] ?? 0),
        ];
    }

    private function options(?Expert $expert = null): array
    {
        return [
            'schools' => CourseCategory::roots()->orderBy('name')->get(),
            'users' => $this->linkableUsers($expert),
        ];
    }

    /** Pakar and mentor accounts without a profile yet, plus the one already linked to this profile. */
    private function linkableUsers(?Expert $expert)
    {
        return User::role(['pakar', 'mentor'])
            ->where(fn ($q) => $q->whereDoesntHave('expertProfile')->when($expert?->user_id, fn ($q, $id) => $q->orWhere('id', $id)))
            ->orderBy('name')->get(['id', 'name']);
    }
}
