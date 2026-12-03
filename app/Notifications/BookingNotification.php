<?php

namespace App\Notifications;

use App\Models\Booking;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Booking $booking,
        public string $title,
        public string $message,
        public bool $attachInvoice = false,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->title.' – '.$this->booking->code)
            ->greeting('Halo, '.$notifiable->name.'!')
            ->line($this->message)
            ->line('Venue: '.$this->booking->venue->name.' ('.$this->booking->court->name.')')
            ->line('Jadwal: '.$this->booking->starts_at->translatedFormat('l, d F Y H.i').' – '.$this->booking->ends_at->format('H.i'))
            ->action('Lihat Booking', route('bookings.show', $this->booking));

        // Invoice PDF dilampirkan otomatis saat pembayaran diterima.
        if ($this->attachInvoice) {
            try {
                $this->booking->loadMissing(['venue', 'court', 'items', 'user', 'voucher']);
                $pdf = Pdf::loadView('pdf.invoice', ['booking' => $this->booking])->setPaper('a4')->output();
                $mail->attachData($pdf, 'Invoice-'.$this->booking->code.'.pdf', ['mime' => 'application/pdf'])
                    ->line('Invoice pembayaran terlampir pada email ini (PDF).');
            } catch (\Throwable $e) {
                report($e); // email tetap terkirim walau invoice gagal dibuat
            }
        }

        return $mail->line('Terima kasih telah memakai PlayField.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'booking_id' => $this->booking->id,
            'code' => $this->booking->code,
            'title' => $this->title,
            'message' => $this->message,
            'url' => route('bookings.show', $this->booking),
        ];
    }
}
