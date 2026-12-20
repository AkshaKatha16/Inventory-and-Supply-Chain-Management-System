<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * "Report" class of the class diagram: reportId, reportType, generatedAt, generate(), export(format).
 */
class Report
{
    private readonly string $reportId;

    private readonly Carbon $generatedAt;

    /**
     * @param  array<string, mixed>  $data  figures shown on screen
     * @param  Closure(): iterable<int, array<int, string|float>>  $rows  lazy row source used by export()
     */
    public function __construct(
        private readonly string $reportType,
        private readonly array $data,
        private readonly Closure $rows,
    ) {
        $this->reportId = (string) Str::uuid();
        $this->generatedAt = now();
    }

    public function reportId(): string
    {
        return $this->reportId;
    }

    public function reportType(): string
    {
        return $this->reportType;
    }

    public function generatedAt(): Carbon
    {
        return $this->generatedAt;
    }

    /**
     * @return array<string, mixed>
     */
    public function generate(): array
    {
        return $this->data;
    }

    /**
     * @return iterable<int, array<int, string|float>>
     */
    public function export(string $format = 'csv'): iterable
    {
        if (strtolower($format) !== 'csv') {
            throw new InvalidArgumentException("Unsupported export format: {$format}");
        }

        return ($this->rows)();
    }
}
