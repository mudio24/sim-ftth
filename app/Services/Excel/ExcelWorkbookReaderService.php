<?php

namespace App\Services\Excel;

use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReader;
use RuntimeException;

class ExcelWorkbookReaderService
{
    /**
     * @return list<string>
     */
    public function listSheets(string $storedPath, string $disk = 'local'): array
    {
        $absolutePath = $this->resolvePath($storedPath, $disk);
        $reader = $this->createReader($absolutePath);

        if (method_exists($reader, 'listWorksheetNames')) {
            /** @var list<string> $names */
            $names = $reader->listWorksheetNames($absolutePath);

            return array_values(array_filter(array_map('strval', $names), static fn (string $name): bool => $name !== ''));
        }

        $spreadsheet = $reader->load($absolutePath);
        try {
            return $spreadsheet->getSheetNames();
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }

    /**
     * Read header columns and non-empty data rows with exact 1-based Excel row numbers.
     *
     * @return array{
     *     sheet_name: string,
     *     headers: list<string>,
     *     rows: list<array{row_number: int, data: array<string, string>}>,
     *     raw_sample_rows: list<array<string, string>>
     * }
     */
    public function readSheet(string $storedPath, ?string $sheetName = null, string $disk = 'local'): array
    {
        $absolutePath = $this->resolvePath($storedPath, $disk);
        $availableSheets = $this->listSheets($storedPath, $disk);

        if ($availableSheets === []) {
            throw new RuntimeException('File Excel tidak memiliki worksheet yang dapat dibaca.');
        }

        $targetSheet = ($sheetName !== null && in_array($sheetName, $availableSheets, true))
            ? $sheetName
            : $availableSheets[0];

        $reader = $this->createReader($absolutePath);

        if (method_exists($reader, 'setLoadSheetsOnly')) {
            $reader->setLoadSheetsOnly([$targetSheet]);
        }

        $spreadsheet = $reader->load($absolutePath);

        try {
            $worksheet = $spreadsheet->getSheetByName($targetSheet) ?? $spreadsheet->getSheet(0);
            $rawRows = $worksheet->toArray(null, true, false, false);
        } finally {
            $spreadsheet->disconnectWorksheets();
        }

        if ($rawRows === []) {
            return [
                'sheet_name' => $targetSheet,
                'headers' => [],
                'rows' => [],
                'raw_sample_rows' => [],
            ];
        }

        $headerRowIndex = $this->detectHeaderRowIndex($rawRows);
        $rawHeaders = $rawRows[$headerRowIndex] ?? [];
        $headers = [];
        $usedHeaderCounts = [];

        foreach ($rawHeaders as $colIndex => $cellValue) {
            $header = trim((string) ($cellValue ?? ''));

            if ($header === '') {
                $header = 'kolom_'.($colIndex + 1);
            }

            if (isset($usedHeaderCounts[$header])) {
                $usedHeaderCounts[$header]++;
                $header = "{$header}_{$usedHeaderCounts[$header]}";
            } else {
                $usedHeaderCounts[$header] = 1;
            }

            $headers[$colIndex] = $header;
        }

        $rows = [];
        $rawSampleRows = [];

        foreach ($rawRows as $zeroBasedIndex => $rawRow) {
            if ($zeroBasedIndex <= $headerRowIndex) {
                continue;
            }

            $rowAssoc = [];
            $hasContent = false;

            foreach ($headers as $colIndex => $headerName) {
                $val = $rawRow[$colIndex] ?? null;
                $str = is_bool($val) ? ($val ? '1' : '0') : trim((string) ($val ?? ''));

                if ($str !== '') {
                    $hasContent = true;
                }

                $rowAssoc[$headerName] = $str;
            }

            if (! $hasContent) {
                continue;
            }

            $rows[] = [
                'row_number' => $zeroBasedIndex + 1,
                'data' => $rowAssoc,
            ];
        }

        foreach (array_slice($rawRows, 0, min(5, count($rawRows))) as $sampleRow) {
            $mapped = [];
            foreach ($sampleRow as $idx => $value) {
                $mapped[(string) $idx] = trim((string) ($value ?? ''));
            }
            $rawSampleRows[] = $mapped;
        }

        return [
            'sheet_name' => $targetSheet,
            'headers' => array_values($headers),
            'rows' => $rows,
            'raw_sample_rows' => $rawSampleRows,
        ];
    }

    private function resolvePath(string $storedPath, string $disk): string
    {
        $storage = Storage::disk($disk);

        if (! $storage->exists($storedPath)) {
            throw new RuntimeException('File import tidak ditemukan pada penyimpanan aman.');
        }

        return $storage->path($storedPath);
    }

    private function createReader(string $absolutePath): IReader
    {
        $reader = IOFactory::createReaderForFile($absolutePath);

        if (method_exists($reader, 'setReadDataOnly')) {
            $reader->setReadDataOnly(true);
        }

        return $reader;
    }

    /**
     * Pick the first row containing at least one non-empty value as the header row.
     *
     * @param  array<int, array<int, mixed>>  $rawRows
     */
    private function detectHeaderRowIndex(array $rawRows): int
    {
        foreach ($rawRows as $index => $row) {
            foreach ($row as $cell) {
                if (trim((string) ($cell ?? '')) !== '') {
                    return $index;
                }
            }
        }

        return 0;
    }
}
