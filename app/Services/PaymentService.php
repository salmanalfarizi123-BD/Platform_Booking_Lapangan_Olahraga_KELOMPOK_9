<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaymentService
{
    public function __construct(protected BookingService $bookings)
    {
    }

    public function driver(): string
    {
        return config('booking.payment_driver');
    }

    /** Ambil pembayaran pending yang masih valid, atau buat baru (idempotent per booking). */
    public function ensurePayment(Booking $booking): Payment
    {
        $existing = $booking->payments()
            ->where('status', PaymentStatus::Pending->value)
            ->latest('id')
            ->first();

        if ($existing && (int) $existing->gross_amount === (int) $booking->amount_due_now) {
            return $existing;
        }

        $payment = Payment::create([
            'booking_id' => $booking->id,
            'order_id' => $booking->code.'-'.strtoupper(Str::random(5)),
            'gross_amount' => $booking->amount_due_now,
            'status' => PaymentStatus::Pending,
            'method' => $this->driver() === 'fake' ? 'simulasi' : null,
        ]);

        if ($this->driver() === 'midtrans') {
            $payment->update(['snap_token' => $this->createSnapToken($booking, $payment)]);
        }

        return $payment;
    }

    protected function createSnapToken(Booking $booking, Payment $payment): string
    {
        $booking->loadMissing(['user', 'venue', 'court']);
        $minutes = max(1, (int) ceil(now()->diffInMinutes($booking->expires_at, false)));

        $response = Http::withBasicAuth((string) config('booking.midtrans.server_key'), '')
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->post($this->snapUrl(), [
                'transaction_details' => [
                    'order_id' => $payment->order_id,
                    'gross_amount' => $payment->gross_amount,
                ],
                'item_details' => [[
                    'id' => $booking->code,
                    'price' => $payment->gross_amount,
                    'quantity' => 1,
                    'name' => Str::limit($booking->venue->name.' - '.$booking->court->name, 50, ''),
                ]],
                'customer_details' => [
                    'first_name' => Str::limit($booking->customer_label, 40, ''),
                    'email' => $booking->user?->email,
                    'phone' => $booking->customer_phone,
                ],
                'expiry' => ['unit' => 'minute', 'duration' => $minutes],
                'callbacks' => ['finish' => route('payments.finish')],
            ]);

        if (! $response->successful() || ! $response->json('token')) {
            Log::error('Midtrans snap gagal', ['status' => $response->status(), 'body' => $response->body()]);
            $payment->update(['status' => PaymentStatus::Failed]);
            throw new BookingException('Gagal membuat transaksi pembayaran. Coba lagi beberapa saat.');
        }

        return $response->json('token');
    }

    public function verifySignature(array $data): bool
    {
        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $key) {
            if (! isset($data[$key])) {
                return false;
            }
        }

        $expected = hash('sha512', $data['order_id'].$data['status_code'].$data['gross_amount'].config('booking.midtrans.server_key'));

        return hash_equals($expected, (string) $data['signature_key']);
    }

    /** Proses notifikasi/status dari Midtrans. Idempotent: aman dipanggil berulang. */
    public function process(array $data): ?Payment
    {
        $payment = Payment::where('order_id', $data['order_id'] ?? '')->first();
        if (! $payment) {
            return null;
        }

        DB::transaction(function () use ($payment, $data) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->first();

            if ($payment->status === PaymentStatus::Paid) {
                return;
            }

            if ((int) round((float) ($data['gross_amount'] ?? 0)) !== (int) $payment->gross_amount) {
                Log::warning('Nominal pembayaran tidak cocok', ['order_id' => $payment->order_id]);

                return;
            }

            $status = $data['transaction_status'] ?? 'pending';
            $fraud = $data['fraud_status'] ?? 'accept';
            $payment->payload = $data;
            $payment->method = $data['payment_type'] ?? $payment->method;

            if ($status === 'settlement' || ($status === 'capture' && $fraud === 'accept')) {
                $payment->status = PaymentStatus::Paid;
                $payment->paid_at = now();
                $payment->save();
                $this->bookings->markPaid($payment->booking, $payment);
            } elseif (in_array($status, ['deny', 'cancel', 'failure'], true)) {
                $payment->status = PaymentStatus::Failed;
                $payment->save();
            } elseif ($status === 'expire') {
                $payment->status = PaymentStatus::Expired;
                $payment->save();
            } else {
                $payment->save();
            }
        });

        return $payment->fresh();
    }

    /** Tarik status langsung dari Midtrans (berguna di localhost yang tidak bisa menerima webhook). */
    public function syncStatus(Payment $payment): Payment
    {
        if ($this->driver() !== 'midtrans' || $payment->status !== PaymentStatus::Pending) {
            return $payment;
        }

        $base = config('booking.midtrans.is_production') ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';

        try {
            $response = Http::withBasicAuth((string) config('booking.midtrans.server_key'), '')
                ->acceptJson()->timeout(15)
                ->get($base.'/v2/'.$payment->order_id.'/status');

            $data = $response->json();
            if (is_array($data) && $this->verifySignature($data)) {
                $this->process($data);
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return $payment->fresh();
    }

    /** Simulasi pembayaran (driver fake, hanya untuk demo/development). */
    public function simulate(Payment $payment, bool $success): void
    {
        abort_unless($this->driver() === 'fake', 404);

        DB::transaction(function () use ($payment, $success) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->first();
            if ($payment->status !== PaymentStatus::Pending) {
                return;
            }

            if ($success) {
                $payment->update(['status' => PaymentStatus::Paid, 'paid_at' => now(), 'method' => 'simulasi']);
                $this->bookings->markPaid($payment->booking, $payment);
            } else {
                $payment->update(['status' => PaymentStatus::Failed]);
            }
        });
    }

    protected function snapUrl(): string
    {
        return config('booking.midtrans.is_production')
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }
}
