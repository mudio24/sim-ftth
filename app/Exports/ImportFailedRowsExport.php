<?php

namespace App\Exports;

use App\Models\ImportBatch;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ImportFailedRowsExport implements FromCollection, ShouldAutoSize, WithHeadings, WithStyles
{
    /**
     * @var list<string>
     */
    private array $sourceHeaders = [];

    public function __construct(
        private readonly ImportBatch $batch,
    ) {
        $first = $this->batch->errors()->first();
        if ($first && is_array($first->row_data)) {
            $this->sourceHeaders = array_keys($first->row_data);
        }
    }

    public function collection(): Collection
    {
        return $this->batch->errors()->get()->map(function ($error): array {
            $row = [];
            $data = is_array($error->row_data) ? $error->row_data : [];

            foreach ($this->sourceHeaders as $header) {
                $row[] = $data[$header] ?? '';
            }

            $row[] = $error->row_number;
            $row[] = $error->error_type;
            $row[] = $error->field_name ?? '';
            $row[] = $error->error_message;

            return $row;
        });
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return array_merge(
            $this->sourceHeaders,
            ['baris_excel', 'jenis_error', 'kolom_error', 'pesan_error'],
        );
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
