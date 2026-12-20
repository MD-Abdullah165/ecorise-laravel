<?php

namespace App\Services;

use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

class CollectionReportSpreadsheet
{
    public function write(string $path, CollectionReport $report, Collection $campaigns, array $summary): void
    {
        $writer = new Writer;
        $writer->openToFile($path);

        $header = (new Style)->setFontBold()->setFontColor('FFFFFF')->setBackgroundColor('19513D');
        $money = (new Style)->setFormat('#,##0.00');

        try {
            $sheet = $writer->getCurrentSheet();
            $sheet->setName('Campaign totals');
            $sheet->setColumnWidth(42, 1);
            $sheet->setColumnWidth(24, 2, 3, 4, 5);
            $writer->addRow($this->row(['EcoRise collection report'], $header));
            $writer->addRow($this->row(['Campaign', $report->campaignLabel($campaigns)]));
            $writer->addRow($this->row(['Period', $report->period()]));
            $writer->addRow($this->row(['Time zone', config('app.display_timezone')]));
            $writer->addRow($this->row(['Campaign', 'Status', 'Completed payments', 'Collection (BDT)', 'Sandbox (BDT)'], $header));

            foreach ($summary['campaigns'] as $campaign) {
                $writer->addRow($this->row([
                    $campaign['title'],
                    $campaign['archived'] ? 'Archived' : 'Active',
                    $campaign['count'],
                    $campaign['collection_cents'] / 100,
                    $campaign['sandbox_cents'] / 100,
                ], money: $money, moneyColumns: [3, 4]));
            }

            $totals = $summary['totals'];
            $writer->addRow($this->row([
                'Total', '', $totals['count'], $totals['collection_cents'] / 100, $totals['sandbox_cents'] / 100,
            ], (new Style)->setFontBold(), $money, [3, 4]));

            $daily = $writer->addNewSheetAndMakeItCurrent();
            $daily->setName('Daily collections');
            $daily->setColumnWidth(17, 1);
            $daily->setColumnWidth(42, 2);
            $daily->setColumnWidth(24, 3, 4, 5);
            $writer->addRow($this->row(['Date', 'Campaign', 'Completed payments', 'Collection (BDT)', 'Sandbox (BDT)'], $header));

            foreach ($summary['daily'] as $day) {
                $writer->addRow($this->row([
                    $day['date'], $day['title'], $day['count'], $day['collection_cents'] / 100, $day['sandbox_cents'] / 100,
                ], money: $money, moneyColumns: [3, 4]));
            }

            $transactions = $writer->addNewSheetAndMakeItCurrent();
            $transactions->setName('Transactions');
            $transactions->setColumnWidth(23, 1, 5, 6, 7, 8);
            $transactions->setColumnWidth(42, 2, 4);
            $transactions->setColumnWidth(27, 3);
            $transactions->setColumnWidth(18, 9, 10);
            $writer->addRow($this->row([
                'Date and time', 'Campaign', 'Donor', 'EcoRise reference', 'Transaction number',
                'Phone number', 'Phone source', 'Payment type', 'Amount (BDT)', 'Status',
            ], $header));

            foreach ($report->transactions()->lazy(500) as $payment) {
                $phone = $payment->reportPhone();
                $writer->addRow($this->row([
                    $payment->collectionDate()->format('Y-m-d H:i:s'),
                    $payment->campaign->title,
                    $payment->user->name,
                    $payment->tran_id,
                    $payment->bank_tran_id ?? '',
                    $phone['number'] ?? '',
                    $phone['source'] ?? 'Unavailable',
                    $payment->isSandbox() ? 'Sandbox test' : 'Recorded',
                    (float) $payment->amount,
                    'Completed',
                ], money: $money, moneyColumns: [8]));
            }
        } finally {
            $writer->close();
        }
    }

    private function row(array $values, ?Style $style = null, ?Style $money = null, array $moneyColumns = []): Row
    {
        $cells = [];

        foreach ($values as $index => $value) {
            // Explicit text cells preserve phone numbers and disable spreadsheet formulas in user data.
            $cells[] = is_string($value)
                ? new StringCell($value, null)
                : Cell::fromValue($value, in_array($index, $moneyColumns, true) ? $money : null);
        }

        return new Row($cells, $style);
    }
}
