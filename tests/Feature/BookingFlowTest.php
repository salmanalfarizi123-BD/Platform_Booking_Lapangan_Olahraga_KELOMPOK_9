<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\VenueStatus;
use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\Court;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use App\Models\Venue;
use App\Models\Voucher;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
        Carbon::setTestNow(Carbon::parse('2026-11-23 09:00:00')); // Senin
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function user(string $role = 'customer'): User
    {
        return User::create(['name' => ucfirst($role), 'email' => Str::random(8).'@test.test', 'phone' => '0812345678', 'password' => 'password123', 'role' => $role]);
    }

    private function court(array $override = []): Court
    {
        $venue = Venue::create([
            'owner_id' => $this->user('owner')->id, 'name' => 'Arena Test', 'address' => 'Jl. Test 1', 'city' => 'Surabaya',
            'open_time' => '08:00', 'close_time' => '23:00', 'status' => VenueStatus::Approved,
        ]);

        return Court::create(array_merge([
            'venue_id' => $venue->id, 'name' => 'Lapangan 1', 'sport' => 'futsal', 'price_regular' => 100000, 'is_active' => true,
        ], $override))->load('venue');
    }

    private function book(Court $court, array $hours, ?User $user = null, string $date = '2026-11-24', ?string $voucher = null): Booking
    {
        return app(BookingService::class)->create($court, Carbon::parse($date), $hours, $user ?? $this->user(), $voucher);
    }

    public function test_double_booking_is_rejected(): void
    {
        $court = $this->court();
        $this->book($court, ['19:00', '20:00']);

        $this->expectException(BookingException::class);
        $this->book($court, ['20:00', '21:00']); // 20:00 bentrok
    }

    public function test_hours_must_be_contiguous(): void
    {
        $this->expectException(BookingException::class);
        $this->book($this->court(), ['10:00', '12:00']);
    }

    public function test_cannot_book_outside_operating_hours_or_in_the_past(): void
    {
        $court = $this->court();

        try {
            $this->book($court, ['05:00']);
            $this->fail('Seharusnya gagal di luar jam operasional');
        } catch (BookingException $e) {
            $this->assertStringContainsString('luar jam operasional', $e->getMessage());
        }

        $this->expectException(BookingException::class);
        $this->book($court, ['08:00'], null, '2026-11-23'); // hari ini jam 08:00 sudah lewat (sekarang 09:00)
    }

    public function test_unpaid_booking_expires_and_releases_the_slot(): void
    {
        $court = $this->court();
        $first = $this->book($court, ['19:00']);

        Carbon::setTestNow(now()->addMinutes(config('booking.hold_minutes') + 1));
        $this->assertSame(1, app(BookingService::class)->expireStale());
        $this->assertSame(BookingStatus::Expired, $first->fresh()->status);

        $second = $this->book($court, ['19:00']); // slot kembali bebas
        $this->assertSame(BookingStatus::PendingPayment, $second->status);
    }

    public function test_pricing_uses_prime_then_weekend_then_regular(): void
    {
        $court = $this->court(['price_weekend' => 150000, 'price_prime' => 200000, 'prime_start' => '18:00', 'prime_end' => '21:00']);

        $this->assertSame(100000, $this->book($court, ['10:00'])->subtotal);                       // Selasa siang
        $this->assertSame(200000, $this->book($court, ['19:00'])->subtotal);                       // jam ramai
        $this->assertSame(150000, $this->book($court, ['10:00'], null, '2026-11-28')->subtotal);   // Sabtu
        $this->assertSame(200000, $this->book($court, ['19:00'], null, '2026-11-28')->subtotal);   // jam ramai > weekend
    }

    public function test_voucher_discount_and_quota(): void
    {
        $court = $this->court();
        Voucher::create(['code' => 'HEMAT10', 'type' => 'percent', 'value' => 10, 'max_discount' => 5000, 'quota' => 1]);

        $booking = $this->book($court, ['10:00'], null, '2026-11-24', 'hemat10');
        $this->assertSame(5000, $booking->discount);       // 10% = 10.000, dibatasi maks 5.000
        $this->assertSame(95000, $booking->total);
        $this->assertSame(1, Voucher::first()->used);

        $this->expectException(BookingException::class);    // kuota habis
        $this->book($court, ['11:00'], null, '2026-11-24', 'HEMAT10');
    }

    public function test_dp_option_sets_partial_amount_due(): void
    {
        $court = $this->court();
        $booking = app(BookingService::class)->create($court, Carbon::parse('2026-11-24'), ['10:00', '11:00'], $this->user(), null, 'dp');

        $this->assertSame(200000, $booking->total);
        $this->assertSame(60000, $booking->amount_due_now); // 30%
    }

    public function test_customer_cancellation_follows_refund_policy(): void
    {
        $service = app(BookingService::class);
        $customer = $this->user();

        $far = $this->book($this->court(), ['19:00'], $customer);                      // > 24 jam
        $far->update(['status' => BookingStatus::Paid, 'paid_amount' => $far->total, 'expires_at' => null]);
        $this->assertSame(100000, $service->cancel($far, $customer));

        $near = $this->book($this->court(), ['19:00'], $customer, '2026-11-23');       // sekitar 10 jam
        $near->update(['status' => BookingStatus::Paid, 'paid_amount' => $near->total, 'expires_at' => null]);
        $this->assertSame(50000, $service->cancel($near, $customer));

        $this->assertSame(2, Refund::count());
    }

    public function test_reschedule_moves_booking_once(): void
    {
        $court = $this->court();
        $customer = $this->user();
        $booking = $this->book($court, ['19:00', '20:00'], $customer);
        $booking->update(['status' => BookingStatus::Paid, 'paid_amount' => $booking->total, 'expires_at' => null]);

        $moved = app(BookingService::class)->reschedule($booking, Carbon::parse('2026-11-25'), '20:00');
        $this->assertSame('2026-11-25 20:00', $moved->starts_at->format('Y-m-d H:i'));
        $this->assertSame('2026-11-25 22:00', $moved->ends_at->format('Y-m-d H:i'));

        $this->book($court, ['19:00', '20:00']); // slot lama kembali bebas

        $this->expectException(BookingException::class); // sudah pernah dijadwal ulang
        app(BookingService::class)->reschedule($moved, Carbon::parse('2026-11-26'), '10:00');
    }

    public function test_midtrans_webhook_requires_valid_signature_and_is_idempotent(): void
    {
        config(['booking.payment_driver' => 'midtrans', 'booking.midtrans.server_key' => 'SB-Mid-server-test']);
        $booking = $this->book($this->court(), ['19:00']);
        $payment = Payment::create(['booking_id' => $booking->id, 'order_id' => $booking->code.'-T1', 'gross_amount' => $booking->amount_due_now, 'status' => 'pending']);

        $payload = [
            'order_id' => $payment->order_id, 'status_code' => '200', 'gross_amount' => '100000.00',
            'transaction_status' => 'settlement', 'payment_type' => 'qris', 'fraud_status' => 'accept',
        ];

        $this->postJson('/payments/notification', $payload + ['signature_key' => 'palsu'])->assertForbidden();
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);

        $signature = hash('sha512', $payload['order_id'].'200'.'100000.00'.'SB-Mid-server-test');
        $this->postJson('/payments/notification', $payload + ['signature_key' => $signature])->assertOk();
        $this->postJson('/payments/notification', $payload + ['signature_key' => $signature])->assertOk(); // kirim ulang

        $fresh = $booking->fresh();
        $this->assertSame(BookingStatus::Paid, $fresh->status);
        $this->assertSame(100000, $fresh->paid_amount); // tidak terhitung dua kali
    }

    public function test_late_payment_on_expired_booking_creates_refund(): void
    {
        config(['booking.payment_driver' => 'midtrans', 'booking.midtrans.server_key' => 'k']);
        $booking = $this->book($this->court(), ['19:00']);
        $payment = Payment::create(['booking_id' => $booking->id, 'order_id' => $booking->code.'-T2', 'gross_amount' => 100000, 'status' => 'pending']);

        Carbon::setTestNow(now()->addHour());
        app(BookingService::class)->expireStale();

        $payload = ['order_id' => $payment->order_id, 'status_code' => '200', 'gross_amount' => '100000.00', 'transaction_status' => 'settlement'];
        $payload['signature_key'] = hash('sha512', $payload['order_id'].'200'.'100000.00'.'k');
        $this->postJson('/payments/notification', $payload)->assertOk();

        $this->assertSame(BookingStatus::Expired, $booking->fresh()->status);
        $this->assertSame(100000, Refund::first()->amount);
    }

    public function test_checkin_window_and_balance_rules(): void
    {
        $court = $this->court();
        $booking = $this->book($court, ['10:00'], null, '2026-11-23');
        $booking->update(['status' => BookingStatus::Paid, 'paid_amount' => 30000, 'expires_at' => null]);

        $service = app(BookingService::class);

        try {
            $service->checkIn($booking); // belum 30 menit sebelum jadwal (sekarang 09:00, jadwal 10:00 → boleh mulai 09:30)
            $this->fail('Seharusnya ditolak');
        } catch (BookingException) {
        }

        Carbon::setTestNow(Carbon::parse('2026-11-23 09:40:00'));

        try {
            $service->checkIn($booking); // masih ada sisa pembayaran
            $this->fail('Seharusnya ditolak karena belum lunas');
        } catch (BookingException $e) {
            $this->assertStringContainsString('sisa pembayaran', strtolower($e->getMessage()));
        }

        $done = $service->checkIn($booking, settleBalance: true);
        $this->assertSame(BookingStatus::CheckedIn, $done->status);
        $this->assertSame(100000, $done->paid_amount);
    }

    public function test_users_cannot_view_other_peoples_bookings(): void
    {
        $booking = $this->book($this->court(), ['10:00']);
        $stranger = $this->user();

        $this->actingAs($stranger)->get(route('bookings.show', $booking))->assertForbidden();
        $this->actingAs($booking->user)->get(route('bookings.show', $booking))->assertOk();
    }

    public function test_filament_panels_are_protected_by_role(): void
    {
        $customer = $this->user();
        $owner = $this->user('owner');
        $admin = $this->user('admin');

        $this->actingAs($customer)->get('/admin')->assertForbidden();
        $this->actingAs($customer)->get('/mitra')->assertForbidden();
        $this->actingAs($owner)->get('/admin')->assertForbidden();
        $this->actingAs($admin)->get('/mitra')->assertForbidden();

        $this->actingAs($owner)->get('/mitra')->assertOk();
        $this->actingAs($admin)->get('/admin')->assertOk();
    }

    public function test_unverified_users_cannot_book(): void
    {
        $court = $this->court();

        $this->actingAs($this->user())
            ->post(route('bookings.store'), ['court_id' => $court->id, 'date' => '2026-11-24', 'hours' => ['10:00'], 'payment_option' => 'full'])
            ->assertRedirect(route('verification.notice'));

        $this->assertSame(0, Booking::count());
    }

    public function test_slots_endpoint_reflects_booked_slots(): void
    {
        $court = $this->court();
        $this->book($court, ['10:00']);

        $json = $this->getJson(route('courts.slots', $court).'?date=2026-11-24')->assertOk()->json('slots');
        $status = collect($json)->pluck('status', 'time');

        $this->assertSame('booked', $status['10:00']);
        $this->assertSame('available', $status['11:00']);
    }
}
