<?php

namespace App\Exports;

use App\Models\Area;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AreaExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    public function query(): Builder
    {
        return Area::query()
            ->withCount(['olts', 'odps', 'customers'])
            ->orderBy('id');
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'kode_wilayah',
            'nama_wilayah',
            'deskripsi',
            'status',
            'jumlah_olt',
            'jumlah_odp',
            'jumlah_pelanggan',
        ];
    }

    /**
     * @param  Area  $row
     * @return list<mixed>
     */
    public function map(mixed $row): array
    {
        return [
            $row->code,
            $row->name,
            $row->description ?? '',
            $row->is_active ? 'aktif' : 'nonaktif',
            (int) $row->olts_count,
            (int) $row->odps_count,
            (int) $row->customers_count,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
