<?php

namespace App\Http\Controllers;

use App\Enums\ImportEntityType;
use App\Exports\AreaExport;
use App\Exports\CustomerExport;
use App\Exports\ImportFailedRowsExport;
use App\Exports\ImportTemplateExport;
use App\Exports\OdpExport;
use App\Exports\OdpPortExport;
use App\Exports\OltExport;
use App\Exports\PonExport;
use App\Models\ActivityLog;
use App\Models\ImportBatch;
use App\Services\Excel\ImportSchemaRegistry;
use App\Services\OdpCapacityService;
use App\Services\SqlBackupService;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportExportController extends Controller
{
    public function downloadTemplate(Request $request, string $entity, ImportSchemaRegistry $registry): BinaryFileResponse
    {
        abort_unless($request->user()?->can('import-export'), 403);

        $entityType = ImportEntityType::tryFrom($entity);
        abort_if($entityType === null, 404);

        $filename = sprintf('template-import-%s.xlsx', $entityType->value);

        return Excel::download(
            new ImportTemplateExport($entityType, $registry),
            $filename,
        );
    }

    public function export(Request $request, string $entity, OdpCapacityService $capacityService): BinaryFileResponse
    {
        abort_unless($request->user()?->can('import-export'), 403);

        $export = match ($entity) {
            'areas' => new AreaExport,
            'olts' => new OltExport,
            'pons' => new PonExport,
            'odps' => new OdpExport($capacityService),
            'ports' => new OdpPortExport,
            'customers' => new CustomerExport,
            default => abort(404),
        };

        $labels = [
            'areas' => 'Wilayah',
            'olts' => 'OLT',
            'pons' => 'PON',
            'odps' => 'ODP',
            'ports' => 'Port ODP',
            'customers' => 'Pelanggan',
        ];

        $filename = sprintf('export-%s-%s.xlsx', $entity, now()->format('Ymd-His'));

        ActivityLog::query()->create([
            'user_id' => $request->user()->id,
            'action' => 'export.downloaded',
            'description' => sprintf('Mengunduh export Excel data %s (%s).', $labels[$entity] ?? $entity, $filename),
            'properties' => [
                'entity' => $entity,
                'filename' => $filename,
            ],
        ]);

        return Excel::download($export, $filename);
    }

    public function exportSql(Request $request, SqlBackupService $sqlBackup): StreamedResponse
    {
        abort_unless($request->user()?->can('manage-sql-backup'), 403);

        $scope = $request->query('scope') === 'full' ? 'full' : 'ftth_data';
        $includeDelete = $request->boolean('include_delete');
        $includeSchema = $request->boolean('include_schema');

        return $sqlBackup->streamExport($scope, $includeDelete, $includeSchema, $request->user());
    }

    public function downloadSafetyBackup(Request $request, string $filename, SqlBackupService $sqlBackup): BinaryFileResponse
    {
        abort_unless($request->user()?->can('manage-sql-backup'), 403);

        $path = $sqlBackup->resolveSafetyBackupPath($filename);
        abort_if($path === null, 404);

        return response()->download($path, basename($path), [
            'Content-Type' => 'application/sql; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function downloadErrors(Request $request, ImportBatch $batch): BinaryFileResponse
    {
        abort_unless($request->user()?->can('import-export'), 403);
        abort_if($batch->errors()->count() === 0, 404);

        $filename = sprintf('laporan-error-import-%d-%s.xlsx', $batch->id, $batch->entity_type->value);

        return Excel::download(new ImportFailedRowsExport($batch), $filename);
    }
}
