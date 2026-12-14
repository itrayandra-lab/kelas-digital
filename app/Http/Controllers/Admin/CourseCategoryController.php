<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Kelola Sekolah and Kelola Program: schools (top categories) and their programs (sub categories). A school has its own
 * page and may show on the homepage; a program groups the classes of a school.
 */
class CourseCategoryController extends Controller
{
    public function index()
    {
        // shortcut: every school on one page; fine for a few dozen schools, paginate past that.
        $schools = CourseCategory::roots()->withCount(['courses', 'children'])
            ->with(['children' => fn ($q) => $q->select('id', 'parent_id')->withCount('courses')])
            ->inSchoolOrder()->get();

        return view('admin.course-categories.index', compact('schools'));
    }

    public function programs(Request $request)
    {
        $schools = $this->schools();
        $school = $schools->firstWhere('id', $request->integer('sekolah'));
        $programs = CourseCategory::whereNotNull('parent_id')->with('parent:id,name')->withCount('courses')
            ->whereIn('parent_id', $school ? [$school->id] : $schools->modelKeys())
            ->orderBy('parent_id')->orderBy('name')->paginate(30)->withQueryString();

        return view('admin.course-categories.programs', compact('schools', 'school', 'programs'));
    }

    public function create()
    {
        return view('admin.course-categories.school', ['school' => null]);
    }

    public function store(Request $request)
    {
        if ($request->filled('parent_id')) {
            $program = CourseCategory::create($request->validate($this->programRules()));

            return redirect()->route('admin.programs.index', ['sekolah' => $program->parent_id])->with('success', "Program {$program->name} ditambahkan ke {$program->parent->name}.");
        }

        $this->authorize('create course categories');
        $data = $request->validate($this->schoolRules() + ['programs' => ['nullable', 'string', 'max:2000', function ($attribute, $value, $fail) {
            $taken = CourseCategory::whereIn('name', $this->lines($value))->pluck('name');
            if ($taken->isNotEmpty()) {
                $fail('Nama program ini sudah dipakai: '.$taken->implode(', ').'. Pakai nama lain.');
            }
        }]]);
        $school = DB::transaction(function () use ($request, $data) {
            // A new school goes to the end of the list; its place is changed with the arrows on Kelola Sekolah.
            $school = CourseCategory::create($this->schoolData($request, $data) + ['sort_order' => (int) CourseCategory::roots()->max('sort_order') + 1]);
            $this->onlyOneFeatured($school);
            foreach ($this->lines($data['programs'] ?? '') as $name) {
                CourseCategory::create(['name' => $name, 'parent_id' => $school->id]);
            }

            return $school;
        });

        return redirect()->route('admin.course-categories.index')->with('success', "Sekolah {$school->name} ditambahkan.");
    }

    public function edit(CourseCategory $courseCategory)
    {
        $this->authorizeFor($courseCategory);

        return $courseCategory->parent_id
            ? view('admin.course-categories.program', ['program' => $courseCategory, 'school' => $courseCategory->parent, 'schools' => $this->schools()])
            : view('admin.course-categories.school', ['school' => $courseCategory]);
    }

    public function update(Request $request, CourseCategory $courseCategory)
    {
        $this->authorizeFor($courseCategory);
        if ($courseCategory->parent_id) {
            $courseCategory->update($request->validate($this->programRules($courseCategory)));

            return redirect()->route('admin.programs.index', ['sekolah' => $courseCategory->parent_id])->with('success', "Program {$courseCategory->name} disimpan.");
        }

        $data = $request->validate($this->schoolRules($courseCategory));
        $old = $courseCategory->image;
        $courseCategory->update($this->schoolData($request, $data));
        if ($old !== $courseCategory->image) {
            $this->deleteImage($old);
        }
        $this->onlyOneFeatured($courseCategory);

        return redirect()->route('admin.course-categories.index')->with('success', "Sekolah {$courseCategory->name} disimpan.");
    }

    /**
     * Moves a school one place up or down, then numbers every school 1, 2, 3 so no two share a place.
     * The sekolah utama stays number 1 and nothing moves above it.
     */
    public function move(CourseCategory $courseCategory, string $direction)
    {
        abort_if((bool) $courseCategory->parent_id, 404);
        if ($courseCategory->featured) {
            return redirect()->route('admin.course-categories.index')
                ->with('error', "{$courseCategory->name} adalah sekolah utama, jadi selalu di urutan 1. Untuk memindahkannya, hilangkan dulu centang Sekolah utama di Edit sekolah.");
        }

        $schools = CourseCategory::roots()->inSchoolOrder()->get()->all();
        $at = collect($schools)->search(fn ($s) => $s->is($courseCategory));
        $to = $direction === 'up' ? $at - 1 : $at + 1;
        if (isset($schools[$to]) && ! $schools[$to]->featured) {
            [$schools[$at], $schools[$to]] = [$schools[$to], $schools[$at]];
        }
        foreach ($schools as $i => $school) {
            if ($school->sort_order !== $i + 1) {
                $school->update(['sort_order' => $i + 1]);
            }
        }

        $place = collect($schools)->search(fn ($s) => $s->is($courseCategory)) + 1;

        return redirect()->route('admin.course-categories.index')->with('success', "{$courseCategory->name} sekarang di urutan {$place}.");
    }

    public function destroy(CourseCategory $courseCategory)
    {
        // Classes keep their category (the database refuses otherwise), and programs would turn into schools.
        $courseCategory->loadCount(['courses', 'children']);
        if ($courseCategory->courses_count || $courseCategory->children_count) {
            return back()->with('error', "{$courseCategory->name} masih punya {$courseCategory->courses_count} kelas dan {$courseCategory->children_count} program. Pindahkan atau hapus dulu, baru hapus {$courseCategory->name}.");
        }
        $courseCategory->delete();
        $this->deleteImage($courseCategory->image);

        return ($courseCategory->parent_id
            ? redirect()->route('admin.programs.index', ['sekolah' => $courseCategory->parent_id])
            : redirect()->route('admin.course-categories.index'))->with('success', "{$courseCategory->name} dihapus.");
    }

    /** "Program awal" on the new-school form: one program name per line. */
    private function lines(?string $text): array
    {
        return array_values(array_unique(array_filter(array_map('trim', preg_split('/\R/', (string) $text)))));
    }

    /** The schools whose programs this user manages: all of them for an admin, a pakar's own otherwise. */
    private function schools()
    {
        $user = auth()->user();

        return CourseCategory::roots()->inSchoolOrder()
            ->when(! $user->can('edit course categories'), fn ($q) => $q->whereIn('id', $user->schools()->select('course_categories.id')))
            ->get(['id', 'name']);
    }

    /** A school is edited by an admin only; a program also by the pakar of its school. */
    private function authorizeFor(CourseCategory $category): void
    {
        if (! $category->parent_id || ! $this->schools()->contains('id', $category->parent_id)) {
            $this->authorize('edit course categories');
        }
    }

    private function programRules(?CourseCategory $program = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('course_categories', 'name')->ignore($program)],
            'parent_id' => ['required', Rule::in($this->schools()->modelKeys())],
            'description' => 'nullable|string|max:1000',
        ];
    }

    private function schoolRules(?CourseCategory $school = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('course_categories', 'name')->ignore($school)],
            'description' => 'required|string|max:1000',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'theme' => ['required', Rule::in(array_keys(CourseCategory::THEMES))],
        ];
    }

    private function schoolData(Request $request, array $data): array
    {
        return [
            'name' => $data['name'],
            'description' => $data['description'],
            'theme' => $data['theme'],
            'on_homepage' => $request->boolean('on_homepage'),
            'featured' => $request->boolean('on_homepage') && $request->boolean('featured'),
        ] + ($request->hasFile('image') ? ['image' => $request->file('image')->store('schools', 'public')] : []);
    }

    /** The homepage has room for one wide "flagship" card. */
    private function onlyOneFeatured(CourseCategory $school): void
    {
        if ($school->featured) {
            CourseCategory::roots()->whereKeyNot($school->id)->where('featured', true)->get()->each->update(['featured' => false]);
        }
    }

    /** Only uploaded pictures are removed; the ones shipped in public/img stay. */
    private function deleteImage(?string $path): void
    {
        if ($path && ! str_starts_with($path, 'img/')) {
            Storage::disk('public')->delete($path);
        }
    }
}
