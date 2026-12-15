<?php

namespace App\Exports;

use App\Models\Pon;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PonExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    public function query(): Builder
    {
        return Pon::query()
            ->with('olt.area')
            ->withCount('odps')
            ->orderBy('id');
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'kode_wilayah',
            'kode_olt',
            'nama_olt',
            'nomor_pon',
            'label_pon',
            'status',
            'jumlah_odp',
            'deskripsi',
        ];
    }

    /**
     * @param  Pon  $row
     * @return list<mixed>
     */
    public function map(mixed $row): array
    {
        return [
            $row->olt?->area?->code ?? '',
            $row->olt?->code ?? '',
            $row->olt?->name ?? '',
            $row->pon_number,
            $row->label ?? '',
            $row->is_active ? 'aktif' : 'nonaktif',
            (int) $row->odps_count,
            $row->description ?? '',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
