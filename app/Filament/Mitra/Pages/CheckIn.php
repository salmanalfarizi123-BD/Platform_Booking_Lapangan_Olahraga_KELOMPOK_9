<?php

namespace App\Filament\Mitra\Pages;

use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Services\BookingService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Gate;

class CheckIn extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-qr-code';

    protected static ?string $navigationLabel = 'Check-in pemain';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.mitra.checkin';

    public string $code = '';

    public ?int $bookingId = null;

    public bool $settle = false;

    public function getTitle(): string
    {
        return 'Check-in pemain';
    }

    public function getBooking(): ?Booking
    {
        return $this->bookingId ? Booking::with(['venue', 'court', 'user'])->find($this->bookingId) : null;
    }

    public function search(): void
    {
        $this->bookingId = null;
        $this->settle = false;

        $code = strtoupper(trim($this->code));
        $booking = $code !== '' ? Booking::with('venue')->where('code', $code)->first() : null;

        if (! $booking || ! Gate::allows('manage', $booking)) {
            Notification::make()->danger()->title('Kode booking tidak ditemukan di venue Anda')->send();

            return;
        }

        $this->bookingId = $booking->id;
    }

    public function checkIn(): void
    {
        $booking = $this->getBooking();
        if (! $booking) {
            return;
        }

        Gate::authorize('manage', $booking);

        try {
            app(BookingService::class)->checkIn($booking, $this->settle);
            Notification::make()->success()->title('Check-in berhasil untuk '.$booking->code)->send();
            $this->reset(['code', 'bookingId', 'settle']);
        } catch (BookingException $e) {
            Notification::make()->danger()->title('Check-in ditolak')->body($e->getMessage())->send();
        }
    }
}
