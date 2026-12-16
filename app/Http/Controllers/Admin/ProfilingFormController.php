<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProfilingQuestion;
use App\Models\ProfilingResponse;
use App\Models\ProfilingStep;
use App\Support\Csv;
use App\Support\ProfilingSheet;
use App\Support\Spreadsheet;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Admin > Form Profil Karyawan: the questions every employee answers before the test, editable here or through Excel. */
class ProfilingFormController extends Controller
{
    private const EXAMPLE = [
        ['Contoh: Posisi Anda', 'Mengenal posisi Anda saat ini.', '', 'pilih satu', 'Sudah berapa lama Anda bekerja di perusahaan?', '', 'Kurang dari 1 tahun | 1-3 tahun | Lebih dari 3 tahun', '', '', '', 'Ya'],
        ['Contoh: Posisi Anda', '', '', 'dropdown', 'Di bagian mana Anda bekerja?', '', 'Produksi | Gudang | Marketing | Lainnya', '', '', '', 'Ya'],
        ['Contoh: Posisi Anda', '', '', 'jawaban singkat', 'Apa jabatan Anda saat ini?', '', '', '', '', '', 'Ya'],
        ['Contoh: Kemampuan', 'Mengenali kemampuan Anda.', '', 'pilih beberapa', 'Kemampuan apa yang Anda miliki?', 'Pilih paling banyak tiga.', 'Administrasi | Berjualan | Mengoperasikan mesin | Lainnya', '', '', '3', 'Ya'],
        ['Contoh: Kemampuan', '', '', 'tabel', 'Bagaimana kemampuan Anda memakai aplikasi berikut?', 'Pilih satu tingkat per baris.', '', 'Microsoft Excel | Email | Canva', 'Belum pernah | Bisa sedikit | Mandiri', '', 'Ya'],
        ['Contoh: Kemampuan', '', '', 'jawaban panjang', 'Ada saran untuk perusahaan?', '', '', '', '', '', 'Tidak'],
    ];

    public function index()
    {
        return view('admin.profiling.index', [
            'steps' => ProfilingStep::with('questions')->orderBy('order')->get(),
            'responses' => ProfilingResponse::count(),
        ]);
    }

    public function export(Request $request)
    {
        $rows = $request->boolean('kosong') ? [ProfilingSheet::HEADER, ...self::EXAMPLE] : ProfilingSheet::rows();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel reads the text as UTF-8
            foreach ($rows as $row) {
                Csv::put($out, $row);
            }
            fclose($out);
        }, $request->boolean('kosong') ? 'template-form-profil.csv' : 'form-profil-karyawan.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:xlsx,csv,txt|max:2048'], [
            'file.required' => 'Pilih file Excel (.xlsx) atau CSV dulu.',
            'file.mimes' => 'File harus Excel (.xlsx) atau CSV.',
            'file.max' => 'File paling besar 2 MB.',
        ]);
        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension()) === 'xlsx' ? 'xlsx' : 'csv';

        try {
            $steps = ProfilingSheet::read(Spreadsheet::grid($file->getRealPath(), $extension));
        } catch (\RuntimeException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }
        ProfilingSheet::replace($steps);
        $count = collect($steps)->sum(fn ($s) => count($s['questions']));

        return redirect()->route('admin.profiling.index')->with('success', "Form diganti: {$count} pertanyaan dalam ".count($steps).' langkah.');
    }

    public function storeStep(Request $request)
    {
        ProfilingStep::create($this->stepData($request) + ['order' => (int) ProfilingStep::max('order') + 1]);

        return redirect()->route('admin.profiling.index')->with('success', 'Langkah ditambahkan. Sekarang tambahkan pertanyaannya.');
    }

    public function updateStep(Request $request, ProfilingStep $step)
    {
        $step->update($this->stepData($request));

        return redirect()->route('admin.profiling.index')->with('success', 'Langkah disimpan.');
    }

    public function destroyStep(ProfilingStep $step)
    {
        $step->delete();

        return redirect()->route('admin.profiling.index')->with('success', "Langkah \"{$step->title}\" dan pertanyaannya dihapus.");
    }

    public function moveStep(ProfilingStep $step, string $direction)
    {
        $this->swap(ProfilingStep::query(), $step, $direction);

        return redirect()->route('admin.profiling.index');
    }

    public function storeQuestion(Request $request, ProfilingStep $step)
    {
        $q = $this->questionData($request);
        $step->questions()->create(ProfilingSheet::attributes($q) + ['code' => ProfilingQuestion::nextCode(), 'order' => (int) $step->questions()->max('order') + 1]);

        return redirect()->route('admin.profiling.index')->with('success', 'Pertanyaan ditambahkan.');
    }

    public function updateQuestion(Request $request, ProfilingQuestion $question)
    {
        $q = $this->questionData($request);
        $stepId = (int) $request->input('profiling_step_id', $question->profiling_step_id);
        $moved = $stepId !== $question->profiling_step_id && ProfilingStep::whereKey($stepId)->exists();
        $question->update(ProfilingSheet::attributes($q, $question) + ($moved
            ? ['profiling_step_id' => $stepId, 'order' => (int) ProfilingQuestion::where('profiling_step_id', $stepId)->max('order') + 1]
            : []));

        return redirect()->route('admin.profiling.index')->with('success', 'Pertanyaan disimpan.');
    }

    public function destroyQuestion(ProfilingQuestion $question)
    {
        $question->delete();

        return redirect()->route('admin.profiling.index')->with('success', 'Pertanyaan dihapus. Jawaban yang sudah masuk tetap tersimpan.');
    }

    public function moveQuestion(ProfilingQuestion $question, string $direction)
    {
        $this->swap(ProfilingQuestion::where('profiling_step_id', $question->profiling_step_id), $question, $direction);

        return redirect()->route('admin.profiling.index');
    }

    private function stepData(Request $request): array
    {
        return $request->validate([
            'title' => 'required|string|max:150',
            'intro' => 'nullable|string|max:300',
        ], ['title.required' => 'Judul langkah perlu diisi.']);
    }

    private function questionData(Request $request): array
    {
        $request->validate(['type' => 'required|string', 'text' => 'required|string', 'max' => 'nullable|integer']);
        $q = [
            'type' => $request->input('type'), 'text' => (string) $request->input('text'), 'hint' => $request->input('hint'),
            'options' => ProfilingSheet::list($request->input('options')), 'rows' => ProfilingSheet::list($request->input('rows')),
            'cols' => ProfilingSheet::list($request->input('cols')),
            'max' => $request->filled('max') ? (int) $request->input('max') : null, 'optional' => $request->boolean('optional'),
        ];
        if ($problem = ProfilingSheet::problem($q)) {
            throw ValidationException::withMessages(['text' => $problem]);
        }

        return $q;
    }

    /** Swaps order with the neighbour above or below, renumbering first so equal orders can't stall a move. */
    private function swap($query, $item, string $direction): void
    {
        $items = $query->orderBy('order')->orderBy('id')->get()->values();
        $i = $items->search(fn ($row) => $row->id === $item->id);
        $j = $direction === 'up' ? $i - 1 : $i + 1;
        if ($j < 0 || $j >= $items->count()) {
            return;
        }
        [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
        foreach ($items as $n => $row) {
            if ($row->order !== $n) {
                $row->update(['order' => $n]);
            }
        }
    }
}
