<?php

namespace App\Exports;

use App\Models\Odp;
use App\Services\OdpCapacityService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class OdpExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    /**
     * @var array<int, array<string, mixed>>
     */
    private array $metrics = [];

    public function __construct(
        private readonly OdpCapacityService $capacityService,
    ) {}

    public function collection(): Collection
    {
        $odps = Odp::query()
            ->with(['pon.olt.area', 'pon.olt.pop', 'odc', 'village'])
            ->orderBy('id')
            ->get();

        $this->metrics = $this->capacityService->calculateForOdps($odps);

        return $odps;
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'kode_wilayah',
            'desa',
            'kode_pop',
            'kode_olt',
            'nomor_pon',
            'kode_odc',
            'nama_odc',
            'kode_odp',
            'nama_odp',
            'status_odp',
            'kondisi_kapasitas',
            'total_port',
            'port_terpakai',
            'port_reserved',
            'port_rusak',
            'port_tersedia',
            'persentase_pemakaian',
            'alamat',
            'petunjuk_lokasi',
            'koordinat',
            'deskripsi',
        ];
    }

    /**
     * @param  Odp  $row
     * @return list<mixed>
     */
    public function map(mixed $row): array
    {
        $metric = $this->metrics[$row->id] ?? [
            'label' => '—',
            'total_ports' => $row->port_capacity,
            'occupied_ports' => 0,
            'reserved_ports' => 0,
            'damaged_ports' => 0,
            'available_ports' => 0,
            'utilization_percentage' => 0.0,
        ];

        $coords = ($row->latitude !== null && $row->longitude !== null)
            ? "{$row->latitude}, {$row->longitude}"
            : '';

        return [
            $row->pon?->olt?->area?->code ?? '',
            $row->village?->name ?? '',
            $row->pon?->olt?->pop?->code ?? '',
            $row->pon?->olt?->code ?? '',
            $row->pon?->pon_number ?? '',
            $row->odc?->code ?? '',
            $row->odc?->name ?? '',
            $row->code,
            $row->name,
            $row->status->value,
            $metric['label'],
            $metric['total_ports'],
            $metric['occupied_ports'],
            $metric['reserved_ports'],
            $metric['damaged_ports'],
            $metric['available_ports'],
            $metric['utilization_percentage'].'%',
            $row->address ?? '',
            $row->location_hint ?? '',
            $coords,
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
