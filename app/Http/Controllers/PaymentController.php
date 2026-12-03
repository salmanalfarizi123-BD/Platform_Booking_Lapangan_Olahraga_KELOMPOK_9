<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(protected PaymentService $payments)
    {
    }

    /** Webhook server-to-server dari Midtrans. */
    public function notification(Request $request)
    {
        $data = $request->all();

        abort_unless($this->payments->verifySignature($data), 403, 'Signature tidak valid.');

        $this->payments->process($data);

        return response()->json(['ok' => true]);
    }

    /** Pengguna kembali dari Snap. Sinkronkan status secara aktif (berguna saat localhost). */
    public function finish(Request $request)
    {
        $payment = Payment::with('booking')->where('order_id', $request->query('order_id'))->first();

        if (! $payment || $payment->booking->user_id !== $request->user()->id) {
            return redirect()->route('bookings.index');
        }

        $this->payments->syncStatus($payment);

        return redirect()->route('bookings.show', $payment->booking)
            ->with('success', 'Status pembayaran diperbarui. Jika belum berubah, tunggu beberapa saat lalu muat ulang halaman.');
    }
}
