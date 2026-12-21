<?php

namespace App\Exports;

use App\Models\Olt;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class OltExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    public function query(): Builder
    {
        return Olt::query()
            ->with(['area', 'pop'])
            ->withCount(['pons', 'odps'])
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
            'kode_pop',
            'nama_pop',
            'kode_olt',
            'nama_olt',
            'merek',
            'model',
            'ip_address',
            'alamat',
            'koordinat',
            'status',
            'jumlah_pon',
            'jumlah_odp',
            'deskripsi',
        ];
    }

    /**
     * @param  Olt  $row
     * @return list<mixed>
     */
    public function map(mixed $row): array
    {
        $coords = ($row->latitude !== null && $row->longitude !== null)
            ? "{$row->latitude}, {$row->longitude}"
            : '';

        return [
            $row->area?->code ?? '',
            $row->area?->name ?? '',
            $row->pop?->code ?? '',
            $row->pop?->name ?? '',
            $row->code,
            $row->name,
            $row->brand ?? '',
            $row->model ?? '',
            $row->ip_address ?? '',
            $row->address ?? '',
            $coords,
            $row->is_active ? 'aktif' : 'nonaktif',
            (int) $row->pons_count,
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
