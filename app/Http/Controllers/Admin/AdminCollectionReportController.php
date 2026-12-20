<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\FilterCollectionReportRequest;
use App\Services\CollectionReport;
use App\Services\CollectionReportSpreadsheet;
use Dompdf\Dompdf;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class AdminCollectionReportController extends Controller
{
    public function index(FilterCollectionReportRequest $request): Response
    {
        $report = new CollectionReport($request->validated());

        $data = DB::transaction(function () use ($report) {
            $campaigns = $report->campaigns();
            $summary = $report->summary($campaigns);

            return [
                'filters' => $report->filters,
                'campaigns' => $campaigns,
                'totals' => $summary['totals'],
                'campaignTotals' => $this->paginate($summary['campaigns'], 'campaign_page', 12),
                'dailyTotals' => $this->paginate($summary['daily'], 'daily_page', 12),
                'transactions' => $report->transactions()->paginate(20, ['*'], 'transaction_page')->withQueryString(),
            ];
        });

        return response()->view('admin.reports.index', $data)->header('Cache-Control', 'private, no-store');
    }

    public function excel(FilterCollectionReportRequest $request, CollectionReportSpreadsheet $spreadsheet): BinaryFileResponse
    {
        $report = new CollectionReport($request->validated());
        $path = tempnam(sys_get_temp_dir(), 'ecorise-collection-');

        if ($path === false) {
            throw new RuntimeException('Unable to create the spreadsheet export.');
        }

        try {
            DB::transaction(function () use ($report, $spreadsheet, $path) {
                $campaigns = $report->campaigns();
                $spreadsheet->write($path, $report, $campaigns, $report->summary($campaigns));
            });

            return response()->download($path, 'ecorise-collection-report.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'private, no-store',
            ])->deleteFileAfterSend();
        } catch (Throwable $exception) {
            if (is_file($path)) {
                unlink($path);
            }

            throw $exception;
        }
    }

    public function pdf(FilterCollectionReportRequest $request): Response
    {
        $report = new CollectionReport($request->validated());
        $html = DB::transaction(function () use ($report) {
            $campaigns = $report->campaigns();
            $summary = $report->summary($campaigns);

            return view('admin.reports.pdf', [
                'period' => $report->period(),
                'campaignLabel' => $report->campaignLabel($campaigns),
                'summary' => $summary,
                'transactions' => $report->transactions()->lazy(500),
            ])->render();
        });

        $document = new Dompdf(['defaultFont' => 'DejaVu Sans', 'isRemoteEnabled' => false]);
        $document->loadHtml($html, 'UTF-8');
        $document->setPaper('A4', 'landscape');
        $document->render();

        $document->getCanvas()->page_text(28, 572, 'EcoRise  |  Collection report', $document->getFontMetrics()->getFont('DejaVu Sans'), 8);
        $document->getCanvas()->page_text(740, 572, 'Page {PAGE_NUM} / {PAGE_COUNT}', $document->getFontMetrics()->getFont('DejaVu Sans'), 8);

        return response($document->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="ecorise-collection-report.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function paginate(Collection $rows, string $pageName, int $perPage): LengthAwarePaginator
    {
        $page = LengthAwarePaginator::resolveCurrentPage($pageName);

        return (new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath(), 'pageName' => $pageName],
        ))->withQueryString();
    }
}
