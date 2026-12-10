<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Schools (top categories) and their programs (sub categories). */
class CourseCategoryController extends Controller
{
    public function index()
    {
        $categories = CourseCategory::with('parent')->withCount('courses')
            ->orderByRaw('COALESCE(parent_id, id), parent_id IS NOT NULL, name')->paginate(30);

        return view('admin.course-categories.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.course-categories.create', ['schools' => CourseCategory::roots()->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255|unique:course_categories,name',
            'parent_id' => ['nullable', Rule::exists('course_categories', 'id')->whereNull('parent_id')],
            'description' => 'nullable|string',
        ]);

        CourseCategory::create($data);

        return redirect()->route('admin.course-categories.index')->with('success', 'Course category created successfully.');
    }

    public function edit(CourseCategory $courseCategory)
    {
        return view('admin.course-categories.edit', [
            'category' => $courseCategory,
            // A school that already has programs stays a school.
            'schools' => $courseCategory->children()->exists() ? collect() : CourseCategory::roots()->whereKeyNot($courseCategory->id)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, CourseCategory $courseCategory)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255|unique:course_categories,name,'.$courseCategory->id,
            'parent_id' => ['nullable', Rule::notIn([$courseCategory->id]), Rule::exists('course_categories', 'id')->whereNull('parent_id'),
                Rule::prohibitedIf(fn () => $courseCategory->children()->exists())],
            'description' => 'nullable|string',
        ]);

        $courseCategory->update($data);

        return redirect()->route('admin.course-categories.index')->with('success', 'Course category updated successfully.');
    }

    public function destroy(CourseCategory $courseCategory)
    {
        $courseCategory->delete();

        return redirect()->route('admin.course-categories.index')->with('success', 'Course category deleted successfully.');
    }
}
