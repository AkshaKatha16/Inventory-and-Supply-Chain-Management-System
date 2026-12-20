<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ExpenseReportFilterRequest;
use App\Http\Requests\Admin\StoreExpenseRequest;
use App\Services\ExpenseReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseReportController extends Controller
{
    public function __construct(private readonly ExpenseReportService $reportService) {}

    public function index(ExpenseReportFilterRequest $request): View
    {
        $report = $this->reportService->generateExpenseReport($request->validated())->generate();

        return view('admin.expenses', compact('report'));
    }

    public function store(StoreExpenseRequest $request): RedirectResponse
    {
        $expense = $this->reportService->recordExpense($request->validated(), $request->user(), $request->ip());

        return redirect()->route('admin.expenses')
            ->with('success', 'Expense of '.number_format((float) $expense->amount, 2)." recorded under {$expense->category}.");
    }

    public function export(ExpenseReportFilterRequest $request): StreamedResponse
    {
        $rows = $this->reportService->generateExpenseReport($request->validated())->export('csv');

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, 'expense-report-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }
}
