<x-filament-panels::page>
    @php($booking = $this->getBooking())

    <x-filament::section heading="Cari booking" description="Ketik kode booking, scan dengan pemindai barcode/QR, atau gunakan kamera.">
        <div style="display:flex; gap:.75rem; flex-wrap:wrap; align-items:flex-start">
            <div style="flex:1; min-width:16rem">
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model="code" wire:keydown.enter="search" placeholder="Contoh: PLF261120AB12" autofocus />
                </x-filament::input.wrapper>
            </div>
            <x-filament::button wire:click="search" icon="heroicon-o-magnifying-glass">Cari</x-filament::button>
        </div>

        <div wire:ignore style="margin-top:1rem"
             x-data="{
                scanning: false,
                reader: null,
                async toggle() {
                    if (this.scanning) { await this.stop(); return; }
                    if (! window.Html5Qrcode) {
                        await new Promise((resolve, reject) => {
                            const s = document.createElement('script');
                            s.src = 'https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js';
                            s.onload = resolve; s.onerror = reject;
                            document.head.appendChild(s);
                        });
                    }
                    this.scanning = true;
                    this.reader = new Html5Qrcode('qr-reader');
                    try {
                        await this.reader.start({ facingMode: 'environment' }, { fps: 10, qrbox: 220 }, async (text) => {
                            await this.stop();
                            await $wire.set('code', text);
                            $wire.search();
                        });
                    } catch (e) { this.scanning = false; alert('Kamera tidak dapat diakses.'); }
                },
                async stop() { if (this.reader) { try { await this.reader.stop(); } catch (e) {} this.reader = null; } this.scanning = false; },
             }">
            <x-filament::button color="gray" icon="heroicon-o-camera" x-on:click="toggle()">
                <span x-text="scanning ? 'Matikan kamera' : 'Scan QR dengan kamera'"></span>
            </x-filament::button>
            <div id="qr-reader" style="max-width:22rem; margin-top:.75rem"></div>
        </div>
    </x-filament::section>

    @if ($booking)
        <x-filament::section :heading="$booking->code">
            <x-slot name="afterHeader">
                <x-filament::badge :color="\App\Filament\Support\BookingUi::statusColor($booking->status)">{{ $booking->status->label() }}</x-filament::badge>
            </x-slot>

            <dl style="display:grid; grid-template-columns:repeat(auto-fit,minmax(12rem,1fr)); gap:1rem">
                <div><dt style="opacity:.6; font-size:.8rem">Pelanggan</dt><dd style="font-weight:600">{{ $booking->customer_label }}</dd><dd style="font-size:.85rem; opacity:.7">{{ $booking->customer_phone }}</dd></div>
                <div><dt style="opacity:.6; font-size:.8rem">Lapangan</dt><dd style="font-weight:600">{{ $booking->venue->name }}</dd><dd style="font-size:.85rem; opacity:.7">{{ $booking->court->name }}</dd></div>
                <div><dt style="opacity:.6; font-size:.8rem">Jadwal</dt><dd style="font-weight:600">{{ $booking->starts_at->translatedFormat('l, d F Y') }}</dd><dd style="font-size:.85rem; opacity:.7">{{ $booking->starts_at->format('H.i') }}–{{ $booking->ends_at->format('H.i') }} ({{ $booking->hours }} jam)</dd></div>
                <div><dt style="opacity:.6; font-size:.8rem">Pembayaran</dt><dd style="font-weight:600">{{ rupiah($booking->paid_amount) }} / {{ rupiah($booking->total) }}</dd>@if ($booking->balance_due > 0)<dd style="font-size:.85rem; color:#e04516">Sisa {{ rupiah($booking->balance_due) }}</dd>@endif</div>
            </dl>

            @if ($booking->status === \App\Enums\BookingStatus::Paid)
                <div style="margin-top:1.25rem; display:flex; flex-direction:column; gap:1rem; align-items:flex-start">
                    @if ($booking->balance_due > 0)
                        <label style="display:flex; gap:.5rem; align-items:center">
                            <x-filament::input.checkbox wire:model="settle" />
                            <span>Saya sudah menerima pelunasan <strong>{{ rupiah($booking->balance_due) }}</strong> dari pemain.</span>
                        </label>
                    @endif
                    <x-filament::button color="success" size="lg" icon="heroicon-o-check-badge" wire:click="checkIn">Check-in sekarang</x-filament::button>
                </div>
            @else
                <p style="margin-top:1rem; opacity:.7">Booking ini tidak dapat di-check-in (status: {{ $booking->status->label() }}).</p>
            @endif
        </x-filament::section>
    @endif
</x-filament-panels::page>
