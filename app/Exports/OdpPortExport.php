<?php

namespace App\Exports;

use App\Models\OdpPort;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class OdpPortExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    public function query(): Builder
    {
        return OdpPort::query()
            ->with(['odp.pon.olt.area', 'customer'])
            ->orderBy('odp_id')
            ->orderBy('port_number');
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'kode_wilayah',
            'kode_olt',
            'nomor_pon',
            'kode_odp',
            'nama_odp',
            'nomor_port',
            'status_port',
            'nama_pelanggan',
            'hp_pelanggan',
            'status_pelanggan',
            'reservasi_untuk',
            'catatan',
        ];
    }

    /**
     * @param  OdpPort  $row
     * @return list<mixed>
     */
    public function map(mixed $row): array
    {
        return [
            $row->odp?->pon?->olt?->area?->code ?? '',
            $row->odp?->pon?->olt?->code ?? '',
            $row->odp?->pon?->pon_number ?? '',
            $row->odp?->code ?? '',
            $row->odp?->name ?? '',
            $row->port_number,
            $row->status->value,
            $row->customer?->name ?? '',
            $row->customer?->phone ?? '',
            $row->customer?->status?->value ?? '',
            $row->reserved_for ?? '',
            $row->notes ?? '',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
