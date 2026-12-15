<?php

namespace App\Exports;

use App\Enums\ImportEntityType;
use App\Services\Excel\ImportSchemaRegistry;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ImportTemplateExport implements Export, WithMultipleSheets
{
    public function __construct(
        private readonly ImportEntityType $entityType,
        private readonly ImportSchemaRegistry $registry,
    ) {}

    /**
     * @return array<int, object>
     */
    public function sheets(): array
    {
        $fields = $this->registry->templateFieldsFor($this->entityType);

        $headers = array_keys($fields);
        $sampleRow = array_map(
            static fn (array $meta): string => $meta['example'],
            array_values($fields),
        );

        $guideRows = [];
        foreach ($fields as $key => $meta) {
            $guideRows[] = [
                $key,
                $meta['label'],
                $meta['required'] ? 'Wajib' : 'Opsional',
                $meta['description'],
                $meta['example'],
            ];
        }

        return [
            new class($headers, [$sampleRow], 'Template') implements FromArray, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
            {
                /**
                 * @param  list<string>  $headers
                 * @param  list<list<string>>  $rows
                 */
                public function __construct(
                    private readonly array $headers,
                    private readonly array $rows,
                    private readonly string $sheetTitle,
                ) {}

                public function array(): array
                {
                    return $this->rows;
                }

                public function headings(): array
                {
                    return $this->headers;
                }

                public function title(): string
                {
                    return $this->sheetTitle;
                }

                public function styles(Worksheet $sheet): array
                {
                    return [
                        1 => ['font' => ['bold' => true]],
                    ];
                }
            },
            new class(['nama_kolom', 'label', 'kebutuhan', 'keterangan', 'contoh'], $guideRows, 'Panduan') implements FromArray, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
            {
                /**
                 * @param  list<string>  $headers
                 * @param  list<list<string>>  $rows
                 */
                public function __construct(
                    private readonly array $headers,
                    private readonly array $rows,
                    private readonly string $sheetTitle,
                ) {}

                public function array(): array
                {
                    return $this->rows;
                }

                public function headings(): array
                {
                    return $this->headers;
                }

                public function title(): string
                {
                    return $this->sheetTitle;
                }

                public function styles(Worksheet $sheet): array
                {
                    return [
                        1 => ['font' => ['bold' => true]],
                    ];
                }
            },
        ];
    }
}
