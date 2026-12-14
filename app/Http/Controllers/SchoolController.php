<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\Expert;
use Illuminate\Support\Collection;

/** School pages and the experts page. Schools are the top course categories, managed in Admin > Kelola Sekolah. */
class SchoolController extends Controller
{
    public function index()
    {
        return view('schools.index', ['schools' => CourseCategory::families()->where('on_homepage', true)->values()]);
    }

    public function show(string $slug)
    {
        $schools = CourseCategory::families();
        $school = $schools->firstWhere('slug', $slug) ?? abort(404);

        // The school's programs as cards; each opens the catalog with every class of that program.
        return view('schools.show', [
            'school' => $school,
            'programs' => $school->children()->withCount(['courses' => fn ($q) => $q->listed(), 'courses as drafts_count' => fn ($q) => $q->classes()->where('is_published', false)])->get(),
            'classCount' => Course::listed()->whereIn('course_category_id', CourseCategory::withChildrenIds([$school->id]))->count(),
            'experts' => $this->expertList()->filter(fn (Expert $e) => $e->schools->contains('slug', $slug))->values(),
            'otherSchools' => $schools->where('on_homepage', true)->where('slug', '!=', $slug)->values(),
        ]);
    }

    public function experts()
    {
        $schools = CourseCategory::families();
        $experts = $this->expertList();

        return view('schools.experts', [
            'groups' => $schools->map(fn ($school) => [
                'school' => $school,
                'experts' => $experts->filter(fn (Expert $e) => $e->schools->contains('slug', $school['slug']))->values(),
            ])->filter(fn ($g) => $g['experts']->isNotEmpty())->values(),
            'total' => $experts->filter(fn (Expert $e) => $e->schools->isNotEmpty())->count(),
        ]);
    }

    private function expertList(): Collection
    {
        return Expert::with(['schools', 'courses' => fn ($q) => $q->listed()->select('id', 'title', 'slug', 'expert_id')])->orderBy('order')->orderBy('name')->get();
    }
}
