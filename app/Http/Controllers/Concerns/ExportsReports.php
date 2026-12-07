<?php

namespace App\Http\Controllers\Concerns;

use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\StreamedResponse;

trait ExportsReports
{
    protected function exportReport(array $report, string $format, string $title)
    {
       $filename = 'laporan-'.$report['from']->format('Y-m')
    .(! empty($report['venueName']) ? '-'.\Illuminate\Support\Str::slug($report['venueName']) : '')
    .(! empty($report['courtName']) ? '-'.\Illuminate\Support\Str::slug($report['courtName']) : '');
    
        if ($format === 'pdf') {
            return Pdf::loadView('pdf.report', ['report' => $report, 'title' => $title])
                ->setPaper('a4', 'landscape')
                ->download($filename.'.pdf');
        }

        return new StreamedResponse(function () use ($report) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, ['Kode', 'Tanggal', 'Jam', 'Venue', 'Lapangan', 'Pelanggan', 'Durasi (jam)', 'Subtotal', 'Diskon', 'Total', 'Biaya Platform', 'Bersih', 'Status']);
            foreach ($report['rows'] as $b) {
                fputcsv($out, [
                    $b->code,
                    $b->play_date->format('Y-m-d'),
                    $b->starts_at->format('H:i').'-'.$b->ends_at->format('H:i'),
                    $b->venue->name,
                    $b->court->name,
                    $b->customer_label,
                    $b->hours,
                    $b->subtotal,
                    $b->discount,
                    $b->total,
                    $b->platform_fee,
                    $b->total - $b->platform_fee,
                    $b->status->label(),
                ]);
            }
            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'.csv"',
        ]);
    }

    /** Rekap bulanan: ?month=YYYY-MM (default bulan ini), opsional venue_id dan court_id. */
    protected function reportRange(\Illuminate\Http\Request $request): array
    {
        $data = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $month = isset($data['month']) ? \Carbon\Carbon::createFromFormat('!Y-m', $data['month']) : now();

        return [$month->copy()->startOfMonth()->startOfDay(), $month->copy()->endOfMonth()->endOfDay()];
    }
}
