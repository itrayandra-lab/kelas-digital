<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Admins (manage enrollments) see every voucher, make ones for all classes and approve the rest. A pakar or mentor
 * makes vouchers for the classes they manage. A pakar's work straight away (the pakar is chosen by us); a mentor's
 * can't be used until an admin approves, again after each edit.
 */
class VoucherController extends Controller
{
    public function index(Request $request)
    {
        $admin = $this->isAdmin();
        $trusted = $this->isTrusted();
        $pending = $admin ? Voucher::whereNull('approved_at')->count() : 0;
        $vouchers = $this->visible()->with(['course:id,title', 'creator:id,name'])
            ->when($admin && $request->query('status') === 'menunggu', fn ($q) => $q->whereNull('approved_at'))
            ->latest()->paginate(15)->withQueryString();

        return view('admin.vouchers.index', compact('vouchers', 'admin', 'trusted', 'pending'));
    }

    public function create()
    {
        return view('admin.vouchers.form', ['voucher' => new Voucher(['discount_type' => 'percent', 'is_active' => true]), 'courses' => $this->paidCourses(), 'admin' => $this->isAdmin(), 'trusted' => $this->isTrusted()]);
    }

    public function store(Request $request)
    {
        Voucher::create($this->validated($request) + [
            'created_by' => $request->user()->id,
            'approved_at' => $this->isTrusted() ? now() : null,
        ]);

        return redirect()->route('admin.vouchers.index')
            ->with('success', $this->isTrusted() ? 'Voucher dibuat dan langsung bisa dipakai.' : 'Voucher dibuat dan menunggu persetujuan admin. Peserta belum bisa memakainya sampai disetujui.');
    }

    public function edit(Voucher $voucher)
    {
        $this->authorizeFor($voucher);

        return view('admin.vouchers.form', ['voucher' => $voucher, 'courses' => $this->paidCourses($voucher->course_id), 'admin' => $this->isAdmin(), 'trusted' => $this->isTrusted()]);
    }

    public function update(Request $request, Voucher $voucher)
    {
        $this->authorizeFor($voucher);
        // An admin's or pakar's save counts as approval; a mentor's change goes back to the admin.
        $voucher->update($this->validated($request, $voucher) + ['approved_at' => $this->isTrusted() ? ($voucher->approved_at ?? now()) : null]);

        return redirect()->route('admin.vouchers.index')
            ->with('success', $this->isTrusted() ? 'Voucher disimpan.' : 'Voucher disimpan dan menunggu persetujuan admin lagi.');
    }

    public function approve(Voucher $voucher)
    {
        $voucher->update(['approved_at' => now()]);

        return back()->with('success', "Voucher {$voucher->code} disetujui dan sekarang bisa dipakai.");
    }

    public function destroy(Voucher $voucher)
    {
        $this->authorizeFor($voucher);
        // Removing a used voucher would clear it from the payments it was used on; only an admin decides that.
        if ($voucher->used_count && ! $this->isAdmin()) {
            return back()->with('error', "Voucher {$voucher->code} sudah dipakai {$voucher->used_count} kali. Matikan saja lewat Edit, atau minta admin menghapusnya.");
        }
        $voucher->delete();

        return redirect()->route('admin.vouchers.index')->with('success', 'Voucher dihapus.');
    }

    private function isAdmin(): bool
    {
        return auth()->user()->can('manage enrollments');
    }

    /** Whose vouchers need no approval. */
    private function isTrusted(): bool
    {
        return $this->isAdmin() || auth()->user()->isPakar();
    }

    /** Every voucher for an admin, otherwise those of the classes this user manages. */
    private function visible()
    {
        return $this->isAdmin() ? Voucher::query() : Voucher::whereIn('course_id', Course::manageableBy(auth()->user())->select('id'));
    }

    private function authorizeFor(Voucher $voucher): void
    {
        abort_unless($this->visible()->whereKey($voucher->id)->exists(), 403);
    }

    /** Paid courses, plus the voucher's own course if it has since become free, so saving the form doesn't widen the voucher to all courses. */
    private function paidCourses(?int $keep = null)
    {
        return Course::manageableBy(auth()->user())->where(fn ($q) => $q->where('course_type', 'paid')->orWhere('id', $keep))
            ->orderBy('title')->get(['id', 'title', 'course_type']);
    }

    private function validated(Request $request, ?Voucher $voucher = null): array
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('vouchers', 'code')->ignore($voucher)],
            'discount_type' => 'required|in:percent,fixed',
            'discount_value' => ['required', 'integer', 'min:1', $request->input('discount_type') === 'percent' ? 'max:100' : 'max:100000000'],
            // Only an admin makes a voucher for every class.
            'course_id' => [$this->isAdmin() ? 'nullable' : 'required', Rule::in(Course::manageableBy($request->user())->pluck('id'))],
            'max_uses' => 'nullable|integer|min:1',
            'berlaku' => 'required|in:selamanya,tanggal',
            'starts_at' => 'exclude_unless:berlaku,tanggal|nullable|date',
            'expires_at' => 'exclude_unless:berlaku,tanggal|required|date|after_or_equal:starts_at|after_or_equal:today',
        ], [
            'code.regex' => 'Kode hanya boleh huruf, angka, strip, dan garis bawah.',
            'course_id.required' => 'Pilih kelas yang mendapat voucher ini.',
            'expires_at.required' => 'Isi tanggal berakhir, atau pilih Selamanya.',
            'expires_at.after_or_equal' => 'Tanggal berakhir tidak boleh sebelum tanggal mulai atau sebelum hari ini.',
            'course_id.in' => 'Pilih salah satu kelas di daftar.',
            'discount_value.max' => 'Potongan persen maksimal 100.',
        ]);

        // "Selamanya" clears both dates. The end date picked still counts, so the voucher runs until that day's last second.
        $forever = $data['berlaku'] === 'selamanya';
        $data['starts_at'] = $forever ? null : ($data['starts_at'] ?? null);
        $data['expires_at'] = $forever ? null : Carbon::parse($data['expires_at'])->endOfDay();
        unset($data['berlaku']);

        return $data + ['is_active' => $request->boolean('is_active')];
    }
}
