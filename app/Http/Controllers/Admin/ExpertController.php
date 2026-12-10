<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseCategory;
use App\Models\Expert;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Experts: class instructors and article authors, chosen from a dropdown in the course and article forms. */
class ExpertController extends Controller
{
    public function index()
    {
        $experts = Expert::with('schools')->withCount(['courses', 'articles'])->orderByDesc('featured')->orderBy('order')->orderBy('name')->paginate(50);

        return view('admin.experts.index', compact('experts'));
    }

    public function create()
    {
        return view('admin.experts.form', ['expert' => new Expert(['order' => Expert::max('order') + 1]), 'schools' => $this->schools()]);
    }

    public function store(Request $request)
    {
        $expert = Expert::create($this->data($request));
        $expert->schools()->sync($request->input('schools', []));

        return redirect()->route('admin.experts.index')->with('success', 'Pakar ditambahkan.');
    }

    public function edit(Expert $expert)
    {
        return view('admin.experts.form', ['expert' => $expert->load('schools'), 'schools' => $this->schools()]);
    }

    public function update(Request $request, Expert $expert)
    {
        $expert->update($this->data($request, $expert));
        $expert->schools()->sync($request->input('schools', []));

        return redirect()->route('admin.experts.index')->with('success', 'Pakar disimpan. Namanya ikut berubah di kelas dan artikelnya.');
    }

    public function destroy(Expert $expert)
    {
        if ($expert->courses()->exists() || $expert->articles()->exists()) {
            return back()->with('error', "{$expert->name} masih tercatat di kelas atau artikel. Ganti pakarnya di sana dulu.");
        }

        $expert->delete();

        return back()->with('success', 'Pakar dihapus.');
    }

    private function data(Request $request, ?Expert $expert = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('experts', 'name')->ignore($expert)],
            'schools' => ['nullable', 'array'],
            'schools.*' => [Rule::exists('course_categories', 'id')->whereNull('parent_id')],
            'order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], ['name.unique' => 'Pakar dengan nama ini sudah ada.']);

        return [
            'name' => trim($data['name']),
            'featured' => $request->boolean('featured'),
            'order' => (int) ($data['order'] ?? 0),
        ];
    }

    private function schools()
    {
        return CourseCategory::roots()->orderBy('name')->get();
    }
}
