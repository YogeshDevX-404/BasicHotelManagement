<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\BeforeSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class OccupancyReportExport implements WithMultipleSheets, WithTitle
{
    public function __construct(
        protected array $report
    ) {}

    public function sheets(): array
    {
        return [
            new GenericArrayExport($this->report['headers'], $this->report['rows'], $this->report['title']),
            new OccupancySummaryExport($this->report['summary']),
        ];
    }

    public function title(): string
    {
        return $this->report['title'];
    }
}

class OccupancySummaryExport implements FromArray, ShouldAutoSize, WithEvents, WithStyles, WithTitle
{
    public function __construct(
        protected array $summary,
        protected string $sheetTitle = 'Occupancy Summary'
    ) {}

    public function array(): array
    {
        return [];
    }

    public function title(): string
    {
        return substr(preg_replace('/[\\\\\/\?\*\[\]:]/', '', $this->sheetTitle) ?: 'Report', 0, 31);
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }

    public function registerEvents(): array
    {
        return [
            BeforeSheet::class => [$this, 'beforeSheet'],
        ];
    }

    public function beforeSheet(BeforeSheet $event): void
    {
        $sheet = $event->sheet->getDelegate();

        $sheet->setCellValueExplicit('A1', 'Metric', DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('B1', 'Value', DataType::TYPE_STRING);

        $row = 2;
        foreach ($this->summary as $label => $value) {
            $sheet->setCellValueExplicit('A'.$row, (string) $label, DataType::TYPE_STRING);

            if (is_int($value) || is_float($value)) {
                $sheet->setCellValueExplicit('B'.$row, $value, DataType::TYPE_NUMERIC);
            } elseif ($label === 'Room Revenue' && is_string($value) && preg_match('/^-?[\d,]+\.\d{2}$/', $value) === 1) {
                $sheet->setCellValueExplicit('B'.$row, (float) str_replace(',', '', $value), DataType::TYPE_NUMERIC);
                $sheet->getStyle('B'.$row)->getNumberFormat()->setFormatCode('#,##0.00');
            } else {
                $sheet->setCellValueExplicit('B'.$row, (string) $value, DataType::TYPE_STRING);
            }

            $row++;
        }
    }
}
