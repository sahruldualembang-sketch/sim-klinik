<?php

namespace App\Exports;

use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ReportExport implements FromCollection, ShouldAutoSize, WithColumnWidths, WithEvents, WithHeadings, WithStyles, WithTitle
{
    public function __construct(protected array $report) {}

    public function collection(): Enumerable
    {
        return match ($this->report['type']) {
            'revenue' => collect($this->report['daily'])->map(fn ($row) => [
                $this->sanitizeCell($row['date']),
                $row['visits'],
                $row['revenue'],
            ]),
            'services' => $this->report['services']->map(fn ($row) => [
                $this->sanitizeCell($row['name']),
                $this->sanitizeCell(ucfirst($row['category'])),
                $row['qty'],
                $row['revenue'],
            ]),
            'finance' => collect()
                ->concat([['Per Kasir', '', '', '']])
                ->concat($this->report['finance']['by_cashier']->map(fn ($row) => [
                    'Per Kasir', $this->sanitizeCell($row['name']), $row['count'], $row['amount'],
                ]))
                ->concat([['', '', '', ''], ['Per Shift', '', '', '']])
                ->concat($this->report['finance']['by_shift']->map(fn ($row) => [
                    'Per Shift', $this->sanitizeCell($row['date'].' '.$row['label']), $row['count'], $row['amount'],
                ]))
                ->concat([['', '', '', ''], ['Rekap Diskon', '', '', '']])
                ->concat($this->report['finance']['discounts']->map(fn ($row) => [
                    'Rekap Diskon', $this->sanitizeCell($row['no_invoice'].' — '.$row['patient']), $this->sanitizeCell($row['date']), $row['discount'],
                ]))
                ->concat([['Rekap Diskon', 'TOTAL DISKON', '', $this->report['finance']['total_discount']]])
                ->concat([['', '', '', ''], ['Piutang Menua', '', '', '']])
                ->concat($this->report['finance']['aging']->map(fn ($row) => [
                    'Piutang Menua', $this->sanitizeCell($row['bucket']), $row['count'], $row['amount'],
                ])),
            default => $this->report['visits']->map(fn ($visit) => [
                $this->sanitizeCell($visit->no_kunjungan),
                $this->sanitizeCell($visit->visit_date?->format('d/m/Y')),
                $this->sanitizeCell($visit->patient?->no_rm),
                $this->sanitizeCell($visit->patient?->name),
                $this->sanitizeCell($visit->polyclinic?->name),
                $this->sanitizeCell($visit->doctor?->user?->name),
                $this->sanitizeCell($visit->status_label),
                (float) ($visit->invoice?->grand_total ?? 0),
                (float) ($visit->invoice?->paid_amount ?? 0),
            ]),
        };
    }

    protected function sanitizeCell(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }

        if (is_numeric($value)) {
            return $value;
        }

        if (preg_match('/^[=+\-@\t\r]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }

    public function headings(): array
    {
        return match ($this->report['type']) {
            'revenue' => ['Tanggal', 'Jumlah Kunjungan', 'Pendapatan (IDR)'],
            'services' => ['Layanan / Tindakan', 'Kategori', 'Qty', 'Pendapatan (IDR)'],
            'finance' => ['Bagian', 'Keterangan', 'Jumlah', 'Total (IDR)'],
            default => ['No. Kunjungan', 'Tanggal', 'No. RM', 'Pasien', 'Poli', 'Dokter', 'Status', 'Total Tagihan', 'Dibayar'],
        };
    }

    public function title(): string
    {
        return match ($this->report['type']) {
            'revenue' => 'Pendapatan',
            'services' => 'Layanan',
            'finance' => 'Keuangan',
            default => 'Kunjungan',
        };
    }

    public function columnWidths(): array
    {
        return [
            'A' => 22,
            'B' => 16,
            'C' => 16,
            'D' => 28,
            'E' => 22,
            'F' => 26,
            'G' => 18,
            'H' => 16,
            'I' => 16,
        ];
    }

    public function styles(Worksheet $sheet): ?array
    {
        $sheet->getStyle('1:1')->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFFFFF'));
        $sheet->getStyle('1:1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('4F46E5');
        $sheet->getStyle('1:1')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

        return [];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $event->sheet->getDelegate()->freezePane('A2');
            },
        ];
    }
}