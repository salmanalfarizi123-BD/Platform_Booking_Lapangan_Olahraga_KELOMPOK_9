<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ExportsReports;
use App\Services\ReportService;
use Illuminate\Http\Request;

class ReportExportController extends Controller
{
    use ExportsReports;

    public function __invoke(Request $request, ReportService $reports)
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $user->isOwner(), 403);

                [$from, $to] = $this->reportRange($request);

        $report = $reports->build(
            $user->isAdmin() ? null : $user->id,
            $from,
            $to,
            $request->integer('venue_id') ?: null
        );

        return $this->exportReport(
            $report,
            $request->query('format', 'csv'),
            $user->isAdmin() ? 'Laporan Platform PlayField' : 'Laporan Pendapatan – '.$user->name
        );
    }
}
