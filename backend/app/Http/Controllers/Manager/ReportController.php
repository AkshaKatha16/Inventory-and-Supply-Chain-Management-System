<?php

namespace App\Http\Controllers\Manager;

use App\Services\ManagerReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends ManagerController
{
    public function __construct(
        private readonly ManagerReportService $managerReportService
    ) {}

    /**
     * Inventory turnover report and supplier performance metrics.
     */
    public function index(Request $request): View
    {
        $days = $this->managerReportService->normalizePeriod($request->query('days'));

        $report = $this->managerReportService->buildReport(
            $this->managerWarehouseId($request),
            $days
        );

        return view('manager.reports', compact('report'));
    }

    /**
     * Download the same report as a CSV file.
     */
    public function export(Request $request): StreamedResponse
    {
        $days = $this->managerReportService->normalizePeriod($request->query('days'));

        $report = $this->managerReportService->buildReport(
            $this->managerWarehouseId($request),
            $days
        );
        $rows = $this->managerReportService->toCsvRows($report);

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, 'warehouse-report-'.$days.'d-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }
}
