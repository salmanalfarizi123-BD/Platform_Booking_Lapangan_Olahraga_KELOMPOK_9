<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">
<style>
  body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #062419; }
  h1 { font-size: 22px; margin: 0; color: #0a3a29; }
  table { width: 100%; border-collapse: collapse; margin-top: 16px; }
  th { background: #effaf4; text-align: left; padding: 8px; border-bottom: 1px solid #dbe5de; }
  td { padding: 8px; border-bottom: 1px solid #eef2ef; }
  .r { text-align: right; } .muted { color: #64748b; } .total td { font-weight: bold; font-size: 14px; }
</style></head>
<body>
  <table style="margin-top:0"><tr>
    <td style="border:0"><h1>PlayField</h1><div class="muted">Invoice booking lapangan</div></td>
    <td class="r" style="border:0"><strong>{{ $booking->code }}</strong><br><span class="muted">{{ $booking->paid_at?->translatedFormat('d F Y H:i') }}</span></td>
  </tr></table>

  <p><strong>Pelanggan</strong><br>{{ $booking->customer_label }}<br>{{ $booking->customer_phone }}</p>
  <p><strong>Venue</strong><br>{{ $booking->venue->name }}, {{ $booking->venue->address }}, {{ $booking->venue->city }}<br>{{ $booking->court->name }} · {{ $booking->starts_at->translatedFormat('l, d F Y') }}</p>

  <table>
    <thead><tr><th>Slot</th><th class="r">Harga</th></tr></thead>
    <tbody>
      @foreach ($booking->items->sortBy('slot_start') as $i)
        <tr><td>{{ $i->slot_start->format('H.i') }} – {{ $i->slot_end->format('H.i') }}</td><td class="r">{{ rupiah($i->price) }}</td></tr>
      @endforeach
      <tr><td class="r">Subtotal</td><td class="r">{{ rupiah($booking->subtotal) }}</td></tr>
      @if ($booking->discount)<tr><td class="r">Diskon {{ $booking->voucher?->code }}</td><td class="r">- {{ rupiah($booking->discount) }}</td></tr>@endif
      <tr class="total"><td class="r">Total</td><td class="r">{{ rupiah($booking->total) }}</td></tr>
      <tr><td class="r">Sudah dibayar</td><td class="r">{{ rupiah($booking->paid_amount) }}</td></tr>
      @if ($booking->balance_due > 0)<tr><td class="r">Sisa dibayar di venue</td><td class="r">{{ rupiah($booking->balance_due) }}</td></tr>@endif
    </tbody>
  </table>
  <p class="muted" style="margin-top:24px">Dokumen ini dibuat otomatis oleh sistem dan sah tanpa tanda tangan.</p>
</body></html>
