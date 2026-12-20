<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Expense;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\Report;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Feature 19: itemized financial expense reports.
 * Mirrors Administrator::generateExpenseReport(): Report and Report::export(format) in the class diagram.
 */
class ExpenseReportService
{
    public const REPORT_TYPE = 'expense';

    /**
     * Administrator::generateExpenseReport(): Report
     *
     * @param  array{from?: string|null, to?: string|null, warehouse_id?: int|string|null, category?: string|null}  $filters
     */
    public function generateExpenseReport(array $filters = []): Report
    {
        return new Report(self::REPORT_TYPE, $this->figures($filters), fn () => $this->exportRows($filters));
    }

    /**
     * @return array<string, mixed>
     */
    private function figures(array $filters): array
    {
        [$from, $to] = $this->period($filters);

        $base = fn (): Builder => $this->query($filters, $from, $to);

        $byCategory = $base()
            ->selectRaw('category, count(*) as lines, sum(amount) as total')
            ->groupBy('category')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row): array => ['category' => $row->category, 'lines' => (int) $row->lines, 'total' => round((float) $row->total, 2)])
            ->all();

        $byWarehouse = $base()
            ->leftJoin('warehouses', 'warehouses.id', '=', 'expenses.warehouse_id')
            ->selectRaw('coalesce(warehouses.name, ?) as warehouse, count(*) as lines, sum(expenses.amount) as total', ['Company-wide'])
            ->groupBy('expenses.warehouse_id', 'warehouses.name')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row): array => ['warehouse' => $row->warehouse, 'lines' => (int) $row->lines, 'total' => round((float) $row->total, 2)])
            ->all();

        $lines = $base()
            ->with(['warehouse', 'recorder'])
            ->orderByDesc('incurred_on')->orderByDesc('expenses.id')
            ->limit(200)
            ->get();

        $grand = round((float) $base()->sum('amount'), 2);

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'lines' => $lines,
            'by_category' => $byCategory,
            'by_warehouse' => $byWarehouse,
            'summary' => [
                'total' => $grand,
                'line_count' => $base()->count(),
                'largest_category' => $byCategory[0]['category'] ?? null,
            ],
            'warehouses' => Warehouse::query()->orderBy('name')->get(['id', 'name']),
            'categories' => Expense::CATEGORIES,
        ];
    }

    /**
     * Rows behind Report::export('csv') (header first). Same filters as the on-screen report.
     *
     * @return iterable<int, array<int, string|float>>
     */
    private function exportRows(array $filters = []): iterable
    {
        [$from, $to] = $this->period($filters);

        yield ['Date', 'Warehouse', 'Category', 'Description', 'Recorded by', 'Amount'];

        foreach ($this->query($filters, $from, $to)->with(['warehouse', 'recorder'])->orderBy('incurred_on')->orderBy('expenses.id')->cursor() as $expense) {
            yield [
                $expense->incurred_on->toDateString(),
                $this->safe($expense->warehouse?->name ?? 'Company-wide'),
                $this->safe($expense->category),
                $this->safe((string) $expense->description),
                $this->safe($expense->recorder?->name ?? ''),
                number_format((float) $expense->amount, 2, '.', ''),
            ];
        }
    }

    /**
     * @param  array{warehouse_id?: int|string|null, category: string, amount: string|float, description?: string|null, incurred_on: string}  $data
     */
    public function recordExpense(array $data, User $actor, ?string $ipAddress = null): Expense
    {
        $expense = Expense::query()->create([
            'warehouse_id' => ! empty($data['warehouse_id']) ? (int) $data['warehouse_id'] : null,
            'recorded_by' => $actor->id,
            'category' => $data['category'],
            'amount' => $data['amount'],
            'description' => $data['description'] ?? null,
            'incurred_on' => $data['incurred_on'],
        ]);

        ActivityLog::query()->create([
            'user_id' => $actor->id,
            'action' => 'expense.recorded',
            'description' => "Recorded {$expense->category} expense of ".number_format((float) $expense->amount, 2).'.',
            'subject_type' => Expense::class,
            'subject_id' => $expense->id,
            'ip_address' => $ipAddress,
        ]);

        return $expense;
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function period(array $filters): array
    {
        $to = ! empty($filters['to']) ? Carbon::parse($filters['to'])->endOfDay() : Carbon::today()->endOfDay();
        $from = ! empty($filters['from']) ? Carbon::parse($filters['from'])->startOfDay() : $to->copy()->subDays(29)->startOfDay();

        return [$from, $to];
    }

    private function query(array $filters, Carbon $from, Carbon $to): Builder
    {
        return Expense::query()
            ->whereBetween('expenses.incurred_on', [$from->toDateString(), $to->toDateString()])
            ->when(! empty($filters['warehouse_id']), fn (Builder $q) => $q->where('expenses.warehouse_id', (int) $filters['warehouse_id']))
            ->when(! empty($filters['category']), fn (Builder $q) => $q->where('expenses.category', $filters['category']));
    }

    /** Stops spreadsheet formula injection in exported text cells. */
    private function safe(string $value): string
    {
        return $value !== '' && in_array($value[0], ['=', '+', '-', '@'], true) ? "'".$value : $value;
    }
}
