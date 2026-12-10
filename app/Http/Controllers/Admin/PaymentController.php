<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // "Mulai gratis" learners also have payment_status pending but status active; only real orders wait here.
        $pendingEnrollments = Enrollment::where('payment_status', 'pending')
            ->where('status', 'pending')
            ->with(['user', 'course'])
            ->latest()
            ->limit(100)
            ->get();

        $allEnrollments = Enrollment::with(['user', 'course'])
            ->latest()
            ->paginate(20);

        return view('admin.payments.index', compact('pendingEnrollments', 'allEnrollments'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }

    /**
     * Approve a payment
     */
    public function approve(Request $request, string $id)
    {
        // markPaid also counts the voucher use, which a plain status update skipped.
        Enrollment::findOrFail($id)->markPaid(['payment_method' => 'manual']);

        return redirect()->back()->with('success', 'Pembayaran disetujui. Peserta sudah bisa membuka kelasnya.');
    }
}
