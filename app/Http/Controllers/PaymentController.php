<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Midtrans\Config;
use Midtrans\Notification;
use Midtrans\Snap;
use Midtrans\Transaction;

class PaymentController extends Controller
{
    public function __construct()
    {
        Config::$serverKey = config('midtrans.server_key');
        Config::$isProduction = config('midtrans.is_production');
        Config::$isSanitized = true;
        Config::$is3ds = true;
        // Without a timeout a slow Midtrans holds PHP workers open. The SDK needs the header key present.
        Config::$curlOptions = [CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 20, CURLOPT_HTTPHEADER => []];
    }

    /**
     * Checks a voucher code for the checkout panel without creating an order.
     */
    public function voucher(Request $request, Course $course)
    {
        $price = (int) $course->price;
        $voucher = Voucher::findByCode($request->input('voucher'));
        $problem = $voucher ? $voucher->problemFor($course) : 'Kode voucher tidak ditemukan.';
        $discount = $problem ? 0 : $voucher->discountFor($price);
        $rupiah = fn (int $amount) => 'Rp'.number_format($amount, 0, ',', '.');

        return response()->json([
            'ok' => $problem === null,
            'message' => $problem ?? 'Voucher dipakai: potongan '.$voucher->label().'.',
            'discount_label' => $rupiah($discount),
            'total_label' => $rupiah($price - $discount),
        ]);
    }

    public function checkout(Request $request, Course $course)
    {
        $user = Auth::user();

        if (! $user) {
            return response()->json(['error' => 'login_required', 'message' => 'Silakan login terlebih dahulu.'], 401);
        }

        abort_unless($course->isVisibleTo($user), 404);

        if ($course->isFreeClass()) {
            return response()->json(['error' => 'free_course'], 400);
        }

        // The voucher is checked again here: the checkout panel's check can be skipped or stale.
        $voucher = null;
        if (trim((string) $request->input('voucher')) !== '') {
            $voucher = Voucher::findByCode($request->input('voucher'));
            $problem = $voucher ? $voucher->problemFor($course) : 'Kode voucher tidak ditemukan.';

            if ($problem) {
                return response()->json(['error' => 'voucher', 'message' => $problem], 422);
            }
        }

        $amount = (int) $course->price - ($voucher?->discountFor((int) $course->price) ?? 0);
        $order = ['payment_status' => 'pending', 'status' => 'pending', 'voucher_id' => $voucher?->id, 'paid_amount' => $amount];

        // The user's row is locked while this runs, so a double click or a second tab can't make a second
        // enrollment or undo a payment that just landed. The voucher row is locked so its uses are counted one by one.
        $enrollment = DB::transaction(function () use ($voucher, $user, $course, $order, $amount) {
            User::whereKey($user->id)->lockForUpdate()->value('id');
            $existing = $user->enrollments()->where('course_id', $course->id)->first();

            if ($existing?->payment_status === 'completed') {
                return 'already_enrolled';
            }
            if ($existing && $this->openOrderMatches($existing, $amount, $voucher?->id)) {
                return $existing;
            }
            if ($voucher && Voucher::lockForUpdate()->find($voucher->id)->isFullFor($user->id, $course->id)) {
                return null;
            }

            if ($existing) {
                // Old tokens expire or belong to failed orders, so every checkout gets a fresh order.
                // A "Mulai gratis" row keeps payment_method 'trial' until paid, so its free chapters stay open meanwhile.
                $existing->update($order);

                return $existing;
            }

            return Enrollment::create($order + [
                'user_id' => $user->id,
                'course_id' => $course->id,
                'enrolled_at' => now(),
                'payment_method' => 'midtrans',
            ]);
        });

        if ($enrollment === 'already_enrolled') {
            return response()->json(['error' => 'already_enrolled'], 400);
        }
        if (! $enrollment) {
            return response()->json(['error' => 'voucher', 'message' => 'Kuota voucher ini sudah habis.'], 422);
        }
        // Paying again for the same total gets the same open order, so the user can't be charged twice.
        if ($this->openOrderMatches($enrollment, $amount, $voucher?->id)) {
            return response()->json(['snap_token' => $enrollment->snap_token, 'enrollment_id' => $enrollment->id]);
        }

        if ($amount === 0) {
            $enrollment->markPaid(['payment_method' => 'voucher']);

            return response()->json(['paid_by_voucher' => true]);
        }

        $params = [
            'transaction_details' => [
                // The voucher is part of the order id: the order that gets paid tells which voucher was used.
                'order_id' => $orderId = 'ENR-'.$enrollment->id.'-'.time().'-'.($voucher?->id ?? 0),
                'gross_amount' => $amount,
            ],
            'customer_details' => [
                'first_name' => $user->name,
                'email' => $user->email,
            ],
            'item_details' => [
                [
                    'id' => $course->id,
                    'price' => $amount,
                    'quantity' => 1,
                    'name' => $course->title,
                ],
            ],
        ];

        try {
            $token = Snap::getSnapToken($params);
            $enrollment->update(['snap_token' => $token, 'order_id' => $orderId]);

            return response()->json(['snap_token' => $token, 'enrollment_id' => $enrollment->id]);
        } catch (\Exception $e) {
            report($e);

            return response()->json(['error' => 'payment', 'message' => 'Pembayaran belum bisa dibuat. Coba lagi beberapa saat lagi.'], 500);
        }
    }

    public function complete(Request $request, Enrollment $enrollment)
    {
        if ($enrollment->user_id !== Auth::id()) {
            abort(403);
        }

        $orderId = (string) $request->input('order_id');

        if (! str_starts_with($orderId, 'ENR-'.$enrollment->id.'-')) {
            abort(422);
        }

        // The browser's success callback can be faked, so ask Midtrans for the real status.
        try {
            $status = Transaction::status($orderId);
        } catch (\Exception $e) {
            return response()->json(['success' => false], 422);
        }

        $paid = $this->apply($enrollment, $orderId, $status);

        return response()->json(['success' => $paid], $paid ? 200 : 422);
    }

    public function notification(Request $request)
    {
        try {
            $notif = new Notification;
        } catch (\Exception $e) {
            return response('OK', 200);
        }

        // getResponse(), not the Notification object: its magic properties always read as unset with "??".
        $status = $notif->getResponse();
        $orderId = (string) ($status->order_id ?? '');

        // Only this site's orders: another site on the same Midtrans account must not touch these rows.
        if (preg_match('/^ENR-(\d+)-\d+(-\d+)?$/', $orderId, $m) && ($enrollment = Enrollment::find($m[1]))) {
            $this->apply($enrollment, $orderId, $status, ['midtrans_response' => $status]);
        }

        return response('OK', 200);
    }

    /**
     * Applies a status Midtrans itself reported for one order. Each checkout makes a new order and older ones stay
     * payable for a day, so the order that gets paid sets the amount and voucher, and only the newest order can
     * reject the row. Returns whether the class is paid.
     */
    private function apply(Enrollment $enrollment, string $orderId, object $status, array $extra = []): bool
    {
        $state = $status->transaction_status ?? null;
        // A card capture flagged by Midtrans' fraud check is not money yet.
        $paid = $state === 'settlement' || ($state === 'capture' && ($status->fraud_status ?? 'accept') === 'accept');

        if ($paid && $enrollment->payment_status === 'completed') {
            if ($enrollment->order_id && $enrollment->order_id !== $orderId) {
                Log::warning('Midtrans: kelas ini dibayar lebih dari sekali, kembalikan salah satu pembayaran.', ['order_id' => $orderId, 'enrollment' => $enrollment->id]);
            }

            return true;
        }

        if ($paid) {
            $voucherId = preg_match('/^ENR-\d+-\d+-(\d+)$/', $orderId, $m) ? ((int) $m[1] ?: null) : $enrollment->voucher_id;
            $enrollment->markPaid($extra + [
                'payment_method' => 'midtrans',
                'order_id' => $orderId,
                'transaction_id' => $status->transaction_id ?? null,
                'paid_amount' => (int) round((float) ($status->gross_amount ?? $enrollment->paid_amount)),
                'voucher_id' => $voucherId,
            ]);

            return true;
        }

        if (in_array($state, ['deny', 'cancel', 'expire'], true) && $enrollment->payment_status !== 'completed'
            && in_array($enrollment->order_id, [null, $orderId], true)) {
            $enrollment->update($extra + ['payment_status' => 'rejected', 'status' => 'inactive']);
        }

        // Whether a refunded learner keeps the class is the admin's call, so the access stays and the log says so.
        if (in_array($state, ['refund', 'partial_refund', 'chargeback', 'partial_chargeback'], true) && $enrollment->order_id === $orderId) {
            Log::warning('Midtrans: pembayaran kelas ini dikembalikan, akses kelasnya masih terbuka. Tutup manual di Pembayaran kalau perlu.', ['order_id' => $orderId, 'status' => $state, 'enrollment' => $enrollment->id]);
        }

        return false;
    }

    /** The row's open order is for this same total and voucher and younger than Midtrans' one-day expiry. */
    private function openOrderMatches(Enrollment $enrollment, int $amount, ?int $voucherId): bool
    {
        $madeAt = (int) (explode('-', (string) $enrollment->order_id)[2] ?? 0);

        return $enrollment->payment_status === 'pending' && $enrollment->snap_token
            && (int) $enrollment->paid_amount === $amount && $enrollment->voucher_id === $voucherId
            && $madeAt > time() - 23 * 3600;
    }

    public function finish(Request $request)
    {
        $enrollmentId = $request->query('enrollment_id');

        if ($enrollmentId) {
            $enrollment = Enrollment::find($enrollmentId);

            if ($enrollment && $enrollment->payment_status === 'completed') {
                return redirect()->route('course.show', $enrollment->course->slug)
                    ->with('message', 'Pembayaran berhasil! Selamat belajar.');
            }
        }

        return redirect()->route('home');
    }

    public function unfinish()
    {
        return redirect()->back()->with('error', 'Pembayaran belum selesai. Silakan coba lagi.');
    }

    public function error()
    {
        return redirect()->back()->with('error', 'Pembayaran gagal. Silakan coba lagi.');
    }
}
