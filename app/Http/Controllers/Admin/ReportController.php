<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportFilterRequest;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(): View
    {
        Gate::authorize('view-reports');

        return view('admin.reports.index');
    }

    public function show(ReportFilterRequest $request, ReportService $reports, string $report): View
    {
        $data = $this->reportData($request, $reports, $report);

        return view('admin.reports.show', [
            'report' => $report,
            'data' => $data,
            'from' => $request->validated('from') ?? today()->startOfMonth()->toDateString(),
            'to' => $request->validated('to') ?? today()->toDateString(),
        ]);
    }

    public function print(ReportFilterRequest $request, ReportService $reports, string $report): View
    {
        return view('admin.reports.print', [
            'data' => $this->reportData($request, $reports, $report),
            'from' => $request->validated('from') ?? today()->startOfMonth()->toDateString(),
            'to' => $request->validated('to') ?? today()->toDateString(),
        ]);
    }

    public function exportCsv(
        ReportFilterRequest $request,
        ReportService $reports,
        string $report,
    ): Response|StreamedResponse {
        Gate::authorize('export-reports');
        $data = $this->reportData($request, $reports, $report);
        $headings = $data['headings'];
        $rows = array_map(
            fn (array $row): array => array_map(fn (string|int $cell): string => $this->safeCsvCell($cell), $row),
            $data['rows'],
        );

        return response()->streamDownload(
            static function () use ($headings, $rows): void {
                $output = fopen('php://output', 'wb');

                if ($output === false) {
                    throw new RuntimeException('The report CSV stream could not be opened.');
                }

                echo "\xEF\xBB\xBF";

                if (fputcsv($output, $headings, ',', '"', '') === false) {
                    throw new RuntimeException('The report headings could not be written to the CSV stream.');
                }

                foreach ($rows as $row) {
                    if (fputcsv($output, $row, ',', '"', '') === false) {
                        throw new RuntimeException('A report row could not be written to the CSV stream.');
                    }
                }

                fclose($output);
            },
            "sies-library-{$report}-report.csv",
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }

    /**
     * @return array{title: string, headings: array<int, string>, rows: array<int, array<int, string|int>>}
     */
    private function reportData(ReportFilterRequest $request, ReportService $reports, string $report): array
    {
        $validated = $request->validated();
        $to = CarbonImmutable::parse($validated['to'] ?? today()->toDateString());
        $from = CarbonImmutable::parse($validated['from'] ?? $to->startOfMonth()->toDateString());

        return $reports->generate($report, $from, $to);
    }

    private function safeCsvCell(string|int $value): string
    {
        $cell = (string) $value;

        if ($cell !== '' && in_array($cell[0], ['=', '+', '-', '@'], true)) {
            return "'{$cell}";
        }

        return $cell;
    }
}
