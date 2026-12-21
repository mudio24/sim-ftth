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
            ->with('villages:id,area_id,name,district')
            ->withCount(['villages', 'pops', 'olts', 'odcs', 'odps', 'customers'])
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
            'jumlah_desa',
            'daftar_desa',
            'jumlah_pop',
            'jumlah_olt',
            'jumlah_odc',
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
        $villagesList = $row->villages
            ->map(fn ($v): string => $v->name.($v->district ? " ({$v->district})" : ''))
            ->join('; ');

        return [
            $row->code,
            $row->name,
            $row->description ?? '',
            $row->is_active ? 'aktif' : 'nonaktif',
            (int) $row->villages_count,
            $villagesList,
            (int) $row->pops_count,
            (int) $row->olts_count,
            (int) $row->odcs_count,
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
