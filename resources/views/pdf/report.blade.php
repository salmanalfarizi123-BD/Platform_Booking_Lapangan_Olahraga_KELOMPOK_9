<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">
<style>
  body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #062419; }
  h1 { font-size: 18px; margin: 0 0 4px; }
  table { width: 100%; border-collapse: collapse; margin-top: 12px; }
  th { background: #effaf4; text-align: left; padding: 5px; border-bottom: 1px solid #dbe5de; }
  td { padding: 5px; border-bottom: 1px solid #eef2ef; } .r { text-align: right; }
</style></head>
<body>
  <h1>{{ $title }}</h1>
  <p>Rekap bulan <strong>{{ $report['from']->translatedFormat('F Y') }}</strong> · Tempat: <strong>{{ $report['venueName'] ?? 'Semua tempat' }}</strong> · Lapangan: <strong>{{ $report['courtName'] ?? 'Semua lapangan' }}</strong></p>
  <p>Booking: <strong>{{ $report['bookings'] }}</strong> · Jam terjual: <strong>{{ $report['hours'] }}</strong> · Pendapatan kotor: <strong>{{ rupiah($report['gross']) }}</strong> · Biaya platform: <strong>{{ rupiah($report['fee']) }}</strong> · Bersih: <strong>{{ rupiah($report['net']) }}</strong></p>
  <h2 style="font-size:13px;margin:14px 0 0">Rekap per lapangan</h2>
  <table>
    <thead><tr><th>Venue</th><th>Lapangan</th><th class="r">Booking</th><th class="r">Jam</th><th class="r">Pendapatan</th></tr></thead>
    <tbody>
      @foreach ($report['byCourt']->sortBy(fn ($r) => $r->venue.'|'.$r->court) as $c)
        <tr><td>{{ $c->venue }}</td><td>{{ $c->court }}</td><td class="r">{{ $c->bookings }}</td><td class="r">{{ $c->hours }}</td><td class="r">{{ rupiah($c->revenue) }}</td></tr>
      @endforeach
    </tbody>
  </table>

  <h2 style="font-size:13px;margin:14px 0 0">Rincian transaksi</h2>
  <table>
    <thead><tr><th>Kode</th><th>Tanggal</th><th>Venue / Lapangan</th><th>Pelanggan</th><th class="r">Jam</th><th class="r">Total</th><th class="r">Biaya</th><th>Status</th></tr></thead>
    <tbody>
      @foreach ($report['rows'] as $b)
        <tr><td>{{ $b->code }}</td><td>{{ $b->play_date->format('d/m/Y') }}</td><td>{{ $b->venue->name }} / {{ $b->court->name }}</td><td>{{ $b->customer_label }}</td><td class="r">{{ $b->hours }}</td><td class="r">{{ rupiah($b->total) }}</td><td class="r">{{ rupiah($b->platform_fee) }}</td><td>{{ $b->status->label() }}</td></tr>
      @endforeach
    </tbody>
  </table>
</body></html>
