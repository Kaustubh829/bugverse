<?php

namespace App\Http\Controllers;

use App\Services\AnalyticsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\Response;

class AnalyticsExportController extends Controller
{
    public function export(Request $request, string $format, AnalyticsService $analytics): Response
    {
        $user = $request->user();
        if (! $user || ! $user->hasScopedPermission('dashboard.view') || ! $user->hasScopedPermission('dashboard.export')) {
            abort(403, 'You do not have permission to export analytics.');
        }

        $filters = $request->only(['project_id', 'developer_id', 'tester_id', 'severity', 'module_id', 'date_from', 'date_to']);
        $metrics = $analytics->getTurnaroundMetrics($user, $filters);
        $devPerformance = $analytics->getDeveloperPerformance($user, $filters);
        $releaseStats = $analytics->getReleaseAnalytics($user, $filters);

        if ($format === 'csv') {
            return response()->streamDownload(function () use ($devPerformance) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Developer', 'Assigned', 'Resolved', 'Avg Hours', 'Median Hours', 'P90 Hours', 'Reopens', 'SLA Breaches']);
                foreach ($devPerformance as $row) {
                    fputcsv($out, [
                        $row['name'], $row['assigned'], $row['resolved'],
                        $row['avg_hours'], $row['median_hours'], $row['p90_hours'],
                        $row['reopen_count'], $row['sla_breaches'],
                    ]);
                }
                fclose($out);
            }, 'bugverse-analytics-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv']);
        }

        if ($format === 'xlsx') {
            $tmpPath = storage_path('app/private/export-'.uniqid().'.xlsx');
            if (! is_dir(dirname($tmpPath))) {
                mkdir(dirname($tmpPath), 0755, true);
            }
            $writer = new Writer();
            $writer->openToFile($tmpPath);
            $writer->addRow(Row::fromValues(['Developer', 'Assigned', 'Resolved', 'Avg Hours', 'Median Hours', 'P90 Hours', 'Reopens', 'SLA Breaches']));
            foreach ($devPerformance as $row) {
                $writer->addRow(Row::fromValues([
                    $row['name'], $row['assigned'], $row['resolved'],
                    $row['avg_hours'], $row['median_hours'], $row['p90_hours'],
                    $row['reopen_count'], $row['sla_breaches'],
                ]));
            }
            $writer->close();

            return response()->download($tmpPath, 'bugverse-analytics-'.now()->format('Ymd-His').'.xlsx')->deleteFileAfterSend(true);
        }

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('exports.analytics-pdf', [
                'metrics' => $metrics,
                'devPerformance' => $devPerformance,
                'releaseStats' => $releaseStats,
                'generatedAt' => now()->format('Y-m-d H:i'),
            ]);

            return $pdf->download('bugverse-analytics-'.now()->format('Ymd-His').'.pdf');
        }

        abort(404);
    }
}
