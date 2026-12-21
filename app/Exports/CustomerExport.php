<?php

namespace App\Exports;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CustomerExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    public function query(): Builder
    {
        return Customer::query()
            ->with(['area', 'village', 'odpPort.odp.odc', 'odpPort.odp.pon.olt.pop'])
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
            'desa',
            'nama_lengkap',
            'nomor_hp',
            'email',
            'alamat_pemasangan',
            'koordinat',
            'paket_layanan',
            'status',
            'tanggal_pasang',
            'kode_pop',
            'nama_pop',
            'kode_olt',
            'nomor_pon',
            'kode_odc',
            'nama_odc',
            'kode_odp',
            'nomor_port',
            'sn_onu',
            'mac_address',
            'catatan',
        ];
    }

    /**
     * @param  Customer  $row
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
            $row->village?->name ?? '',
            $row->name,
            $row->phone ?? '',
            $row->email ?? '',
            $row->address,
            $coords,
            $row->service_package ?? '',
            $row->status->value,
            $row->installed_at?->format('Y-m-d') ?? '',
            $row->odpPort?->odp?->pon?->olt?->pop?->code ?? '',
            $row->odpPort?->odp?->pon?->olt?->pop?->name ?? '',
            $row->odpPort?->odp?->pon?->olt?->code ?? '',
            $row->odpPort?->odp?->pon?->pon_number ?? '',
            $row->odpPort?->odp?->odc?->code ?? '',
            $row->odpPort?->odp?->odc?->name ?? '',
            $row->odpPort?->odp?->code ?? '',
            $row->odpPort?->port_number ?? '',
            $row->onu_serial_number ?? '',
            $row->mac_address ?? '',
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
