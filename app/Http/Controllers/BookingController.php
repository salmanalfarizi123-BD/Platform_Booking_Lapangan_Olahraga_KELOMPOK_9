<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\BookingException;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Court;
use App\Services\BookingService;
use App\Services\PaymentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BookingController extends Controller
{
    public function __construct(protected BookingService $bookings, protected PaymentService $payments)
    {
    }

    public function index(Request $request)
    {
        $status = $request->query('status');

        $bookings = $request->user()->bookings()
            ->with(['venue', 'court', 'review'])
            ->when($status && BookingStatus::tryFrom($status), fn ($q) => $q->where('status', $status))
            ->latest('starts_at')
            ->paginate(8)
            ->withQueryString();

        return view('bookings.index', ['bookings' => $bookings, 'status' => $status]);
    }

    public function store(StoreBookingRequest $request)
    {
        $court = Court::with('venue')->findOrFail($request->integer('court_id'));

        try {
            $booking = $this->bookings->create(
                $court,
                Carbon::createFromFormat('Y-m-d', $request->input('date'))->startOfDay(),
                $request->input('hours'),
                $request->user(),
                $request->input('voucher'),
                $request->input('payment_option'),
            );
        } catch (BookingException $e) {
            return back()->withInput()->withErrors(['booking' => $e->getMessage()]);
        }

        if ($booking->status === BookingStatus::Paid) {
            return redirect()->route('bookings.show', $booking)->with('success', 'Booking terkonfirmasi.');
        }

        return redirect()->route('bookings.pay', $booking);
    }

    public function show(Booking $booking)
    {
        Gate::authorize('view', $booking);

        $booking->load(['venue.owner', 'court', 'items', 'payments', 'refunds', 'review', 'voucher', 'user']);

        return view('bookings.show', ['booking' => $booking]);
    }

    public function pay(Booking $booking)
    {
        Gate::authorize('own', $booking);

        if ($booking->status !== BookingStatus::PendingPayment || $booking->expires_at?->isPast()) {
            return redirect()->route('bookings.show', $booking);
        }

        try {
            $payment = $this->payments->ensurePayment($booking->load(['venue', 'court', 'items', 'user']));
        } catch (BookingException $e) {
            return redirect()->route('bookings.show', $booking)->withErrors(['booking' => $e->getMessage()]);
        }

        return view('bookings.pay', [
            'booking' => $booking,
            'payment' => $payment,
            'driver' => $this->payments->driver(),
        ]);
    }

    public function simulate(Request $request, Booking $booking)
    {
        Gate::authorize('own', $booking);
        abort_unless($this->payments->driver() === 'fake', 404);

        $payment = $booking->payments()->where('status', PaymentStatus::Pending->value)->latest('id')->firstOrFail();
        $this->payments->simulate($payment, $request->input('result') === 'success');

        return redirect()->route('bookings.show', $booking)->with(
            $request->input('result') === 'success' ? 'success' : 'error',
            $request->input('result') === 'success' ? 'Pembayaran (simulasi) berhasil.' : 'Pembayaran (simulasi) digagalkan.'
        );
    }

    public function cancel(Request $request, Booking $booking)
    {
        Gate::authorize('cancel', $booking);
        $request->validate(['reason' => ['nullable', 'string', 'max:200']]);

        try {
            $refund = $this->bookings->cancel($booking, $request->user(), $request->input('reason'));
        } catch (BookingException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        return redirect()->route('bookings.show', $booking)->with(
            'success',
            $refund > 0 ? 'Booking dibatalkan. Refund '.rupiah($refund).' akan diproses admin.' : 'Booking dibatalkan.'
        );
    }

    public function rescheduleForm(Booking $booking)
    {
        Gate::authorize('own', $booking);
        abort_unless($booking->canBeRescheduled(), 403, 'Booking ini tidak dapat dijadwalkan ulang.');

        $booking->load(['venue', 'court']);

        return view('bookings.reschedule', ['booking' => $booking]);
    }

    public function reschedule(Request $request, Booking $booking)
    {
        Gate::authorize('own', $booking);

        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start' => ['required', 'regex:/^([01]\d|2[0-3]):00$/'],
        ]);

        try {
            $this->bookings->reschedule($booking, Carbon::createFromFormat('Y-m-d', $data['date'])->startOfDay(), $data['start']);
        } catch (BookingException $e) {
            return back()->withInput()->withErrors(['booking' => $e->getMessage()]);
        }

        return redirect()->route('bookings.show', $booking)->with('success', 'Jadwal berhasil dipindahkan.');
    }

    public function invoice(Booking $booking)
    {
        Gate::authorize('view', $booking);
        abort_unless(in_array($booking->status, [BookingStatus::Paid, BookingStatus::CheckedIn, BookingStatus::Completed], true), 403, 'Invoice tersedia setelah pembayaran.');

        $booking->load(['venue', 'court', 'items', 'user', 'voucher']);

        return Pdf::loadView('pdf.invoice', ['booking' => $booking])
            ->setPaper('a4')
            ->download('Invoice-'.$booking->code.'.pdf');
    }

    public function ticket(Booking $booking)
    {
        Gate::authorize('view', $booking);
        abort_unless(in_array($booking->status, [BookingStatus::Paid, BookingStatus::CheckedIn, BookingStatus::Completed], true), 403, 'E-ticket tersedia setelah pembayaran.');

        $booking->load(['venue', 'court', 'items']);

        return view('bookings.ticket', ['booking' => $booking]);
    }
}
