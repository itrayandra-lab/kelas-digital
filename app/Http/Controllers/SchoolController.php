<?php

namespace App\Http\Controllers;

use App\Models\CourseCategory;
use App\Models\Expert;
use Illuminate\Support\Collection;

/** Learning Family ("school") pages and the experts page. Schools live in config/homepage.php, experts in the database. */
class SchoolController extends Controller
{
    private const CLASSES_PER_PROGRAM = 6;

    public function show(string $slug)
    {
        $schools = $this->schools();
        $school = $schools->firstWhere('slug', $slug) ?? abort(404);

        // One block per program (sub category) of the school with its newest classes; classes filed under the school
        // itself come first. The rest of a program is one click away in the catalog.
        $root = CourseCategory::roots()->where('slug', $slug)->first();
        $programs = $root
            ? CourseCategory::whereKey($root->id)->orWhere('parent_id', $root->id)
                ->withCount('courses')
                ->with(['courses' => fn ($q) => $q->with('category')->withCount('lessons')->latest()->limit(self::CLASSES_PER_PROGRAM)])
                ->get()
                ->sortBy(fn ($cat) => $cat->id === $root->id ? '' : $cat->name)
                ->filter(fn ($cat) => $cat->courses_count > 0)
                ->values()
            : collect();

        return view('schools.show', [
            'school' => $school,
            'programs' => $programs,
            'experts' => $this->expertList()->filter(fn (Expert $e) => $e->schools->contains('slug', $slug))->values(),
            'otherSchools' => $schools->where('slug', '!=', $slug)->values(),
        ]);
    }

    public function experts()
    {
        $schools = $this->schools();
        $experts = $this->expertList();

        return view('schools.experts', [
            'groups' => $schools->map(fn ($school) => [
                'school' => $school,
                'experts' => $experts->filter(fn (Expert $e) => $e->schools->contains('slug', $school['slug']))->values(),
            ])->filter(fn ($g) => $g['experts']->isNotEmpty())->values(),
            'total' => $experts->filter(fn (Expert $e) => $e->schools->isNotEmpty())->count(),
        ]);
    }

    private function schools(): Collection
    {
        return collect(config('homepage.families'))->where('active', true)->sortBy('order')->values();
    }

    private function expertList(): Collection
    {
        return Expert::with(['schools', 'courses' => fn ($q) => $q->select('id', 'title', 'slug', 'expert_id')])->orderBy('order')->orderBy('name')->get();
    }
}
