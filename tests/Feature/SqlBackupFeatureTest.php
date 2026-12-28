<?php

namespace Tests\Feature;

use App\Enums\CustomerStatus;
use App\Enums\OdpPortStatus;
use App\Enums\OdpStatus;
use App\Livewire\ImportExport\SqlImport;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Odp;
use App\Models\OdpPort;
use App\Models\Olt;
use App\Models\Pon;
use App\Models\User;
use App\Services\SqlBackupService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SqlBackupFeatureTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operator;

    private User $teknisi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->admin = User::factory()->create(['is_active' => true]);
        $this->admin->assignRole('admin');

        $this->operator = User::factory()->create(['is_active' => true]);
        $this->operator->assignRole('operator');

        $this->teknisi = User::factory()->create(['is_active' => true]);
        $this->teknisi->assignRole('teknisi');
    }

    public function test_admin_can_export_ftth_and_full_sql_backups(): void
    {
        $area = Area::query()->create(['code' => 'SQL1', 'name' => 'Wilayah SQL', 'is_active' => true]);
        $olt = Olt::query()->create(['area_id' => $area->id, 'code' => 'OLT-SQL', 'name' => 'OLT SQL', 'is_active' => true]);
        $pon = Pon::query()->create(['olt_id' => $olt->id, 'pon_number' => 1, 'is_active' => true]);
        $odp = Odp::query()->create(['area_id' => $area->id, 'pon_id' => $pon->id, 'code' => 'ODP-SQL', 'name' => 'ODP SQL', 'status' => OdpStatus::Active]);
        $port = OdpPort::query()->create(['odp_id' => $odp->id, 'port_number' => 1, 'status' => OdpPortStatus::Occupied]);
        Customer::query()->create([
            'area_id' => $area->id,
            'odp_port_id' => $port->id,
            'name' => "Grant O'Connor; Drop",
            'phone' => '081234567890',
            'address' => 'Use Jl. Mawar; No. 5',
            'status' => CustomerStatus::Active,
        ]);

        // FTTH export route
        $ftthResponse = $this->actingAs($this->admin)
            ->get(route('import-export.sql.export', ['scope' => 'ftth_data', 'include_delete' => 1]));

        $ftthResponse->assertOk();
        $ftthContent = $ftthResponse->streamedContent();

        $this->assertStringContainsString('SIM FTTH SQL Backup', $ftthContent);
        $this->assertStringContainsString('DELETE FROM `customers`;', $ftthContent);
        $this->assertStringContainsString('INSERT INTO `areas`', $ftthContent);
        $this->assertStringContainsString("'081234567890'", $ftthContent);
        $this->assertStringNotContainsString('INSERT INTO `users`', $ftthContent);
        $this->assertStringNotContainsString('INSERT INTO `sessions`', $ftthContent);
        $this->assertStringNotContainsString('INSERT INTO `migrations`', $ftthContent);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->admin->id,
            'action' => 'sql.exported',
        ]);

        // Full export includes schema + users table
        $fullResponse = $this->actingAs($this->admin)
            ->get(route('import-export.sql.export', ['scope' => 'full', 'include_schema' => 1]));

        $fullResponse->assertOk();
        $fullContent = $fullResponse->streamedContent();

        $this->assertStringContainsString('CREATE TABLE IF NOT EXISTS', $fullContent);
        $this->assertStringContainsString('INSERT INTO `users`', $fullContent);
        $this->assertStringContainsString('INSERT INTO `roles`', $fullContent);
    }

    public function test_round_trip_sql_export_preview_confirm_and_import_restores_data(): void
    {
        Storage::fake('local');

        $area = Area::query()->create(['code' => 'RT1', 'name' => 'Round Trip', 'is_active' => true]);
        Customer::query()->create([
            'area_id' => $area->id,
            'name' => "Grant O'Connor; Reset",
            'phone' => '081299998888',
            'address' => 'Use Jl. Kenanga; Blok B',
            'status' => CustomerStatus::Pending,
        ]);

        $dump = app(SqlBackupService::class)->generateDump('ftth_data', true, false);

        // Simulate data wiped before restoring backup
        Customer::query()->forceDelete();
        Area::query()->forceDelete();
        $this->assertSame(0, Customer::query()->count());
        $this->assertSame(0, Area::query()->count());

        $file = UploadedFile::fake()->createWithContent('restore-ftth.sql', $dump);

        Livewire::actingAs($this->admin)
            ->test(SqlImport::class)
            ->set('sqlFile', $file)
            ->call('preview')
            ->assertHasNoErrors()
            ->assertSet('analysis.can_execute', true)
            ->assertSet('analysis.has_destructive', true)
            // Must check confirmation before executing
            ->call('execute')
            ->assertHasErrors('confirmed')
            // Confirm and execute
            ->set('confirmed', true)
            ->call('execute')
            ->assertHasNoErrors()
            ->assertSee('Import SQL Berhasil Dijalankan');

        $restored = Customer::query()->firstOrFail();
        $this->assertSame("Grant O'Connor; Reset", $restored->name);
        $this->assertSame('081299998888', $restored->phone);
        $this->assertSame('Use Jl. Kenanga; Blok B', $restored->address);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->admin->id,
            'action' => 'sql.imported',
        ]);

        // Verify pre-import safety backup was created and is downloadable only by Admin
        $backups = app(SqlBackupService::class)->listSafetyBackups();
        $this->assertNotEmpty($backups);
        $backupFile = $backups[0]['filename'];

        $this->actingAs($this->admin)
            ->get(route('import-export.sql.backups.download', $backupFile))
            ->assertOk();

        $this->actingAs($this->operator)
            ->get(route('import-export.sql.backups.download', $backupFile))
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->get(route('import-export.sql.backups.download', 'invalid-name.sql'))
            ->assertNotFound();
    }

    public function test_create_table_with_delete_and_failing_insert_rolls_back_dml_atomically(): void
    {
        Storage::fake('local');

        $area = Area::query()->create(['code' => 'SAFE1', 'name' => 'Data Lama Aman', 'is_active' => true]);

        $sql = implode("\n", [
            'CREATE TABLE IF NOT EXISTS `areas` (`id` INTEGER PRIMARY KEY, `code` TEXT, `name` TEXT);',
            'DELETE FROM `areas`;',
            "INSERT INTO `areas` (`id`, `code`, `name`, `is_active`) VALUES (1, 'DUP', 'Baru 1', 1);",
            "INSERT INTO `areas` (`id`, `code`, `name`, `is_active`) VALUES (1, 'DUP', 'Gagal Duplicate PK', 1);",
        ]);

        $service = app(SqlBackupService::class);
        $analysis = $service->analyzeSql($sql);
        $this->assertTrue($analysis['can_execute']);
        $this->assertTrue($analysis['has_ddl']);
        $this->assertFalse($analysis['has_non_create_ddl']);

        try {
            $service->executeImport($sql, $this->admin, 'broken-mixed.sql');
            $this->fail('Seharusnya melempar DomainException karena duplicate PK.');
        } catch (\DomainException) {
            // Expected rollback!
        }

        // Old row must still exist intact because DELETE + INSERT ran inside DB::transaction()
        $this->assertDatabaseHas('areas', ['id' => $area->id, 'code' => 'SAFE1', 'name' => 'Data Lama Aman']);

        // Safety backup created before execution contains the old row
        $backups = $service->listSafetyBackups();
        $this->assertNotEmpty($backups);
        $backupContent = Storage::disk('local')->get(SqlBackupService::SAFETY_BACKUP_DIR.'/'.$backups[0]['filename']);
        $this->assertStringContainsString('Data Lama Aman', (string) $backupContent);
    }

    public function test_analyzer_blocks_dangerous_sql_and_system_tables(): void
    {
        $service = app(SqlBackupService::class);

        $dangerousCases = [
            "GRANT ALL ON *.* TO 'x'@'%';",
            'DROP DATABASE sim_ftth;',
            'USE other_db;',
            '/*!50000 DROP TABLE users */;',
            'DELETE FROM migrations;',
            "INSERT INTO sessions (id, payload, last_activity) VALUES ('1', 'x', 1);",
            "INSERT INTO areas (code, name) SELECT 'X', 'Y' INTO OUTFILE '/tmp/pwn';",
            "INSERT INTO other_db.areas (code, name) VALUES ('X', 'Y');",
            "INSERT INTO areas (code, name) VALUES ('unclosed);",
        ];

        foreach ($dangerousCases as $badSql) {
            $analysis = $service->analyzeSql($badSql);
            $this->assertFalse($analysis['can_execute'], "Seharusnya diblokir: {$badSql}");
            $this->assertNotEmpty($analysis['errors'], "Seharusnya ada pesan error: {$badSql}");
        }
    }

    public function test_only_admin_can_access_sql_export_and_import(): void
    {
        // Tab default adalah Excel: konten SQL tidak ikut tampil
        $this->actingAs($this->admin)
            ->get(route('import-export.index'))
            ->assertOk()
            ->assertSee('Metode Excel (.xlsx / .csv)')
            ->assertSee('Metode SQL (.sql)')
            ->assertDontSee('1. Tambah Data Saja');

        $this->actingAs($this->admin)
            ->get(route('import-export.index', ['metode' => 'sql']))
            ->assertOk()
            ->assertSee('Export &amp; Import SQL (.sql)', false)
            ->assertSee("mode: 'safe'", false)
            ->assertSee('1. Tambah Data Saja')
            ->assertSee('2. Pindah ke Server Baru')
            ->assertSee('3. Ganti Total Data Lama')
            ->assertSee('Mode Aman: Tidak menghapus data lama')
            ->assertDontSee('Riwayat Import Data');

        // Default operator is blocked from import/export & SQL backup
        $this->actingAs($this->operator)
            ->get(route('import-export.sql.export'))
            ->assertForbidden();

        $this->actingAs($this->operator)
            ->get(route('import-export.sql.import'))
            ->assertForbidden();

        // Even an operator with custom Excel import/export permissions cannot access SQL backup
        $this->operator->givePermissionTo(['import-data', 'export-data']);
        $this->actingAs($this->operator->fresh())
            ->get(route('import-export.index'))
            ->assertOk()
            ->assertDontSee('Backup Data FTTH');

        // Halaman Import SQL: judul bersih (tanpa &amp;amp;) dan penunjuk langkah tampil
        $this->actingAs($this->admin)
            ->get(route('import-export.sql.import'))
            ->assertOk()
            ->assertSee('Import File SQL (.sql)')
            ->assertSee('Pilih file .sql')
            ->assertSee('Periksa &amp; preview', false)
            ->assertDontSee('&amp;amp;', false);

        // Operator tidak melihat tab SQL, bahkan jika memaksa ?metode=sql
        $this->actingAs($this->operator->fresh())
            ->get(route('import-export.index', ['metode' => 'sql']))
            ->assertOk()
            ->assertDontSee('Backup Data FTTH')
            ->assertDontSee('Metode SQL (.sql)')
            ->assertSee('Riwayat Import Data');

        $this->actingAs($this->operator->fresh())
            ->get(route('import-export.sql.export'))
            ->assertForbidden();

        $this->actingAs($this->operator->fresh())
            ->get(route('import-export.sql.import'))
            ->assertForbidden();

        // Teknisi blocked as well
        $this->actingAs($this->teknisi)
            ->get(route('import-export.sql.export'))
            ->assertForbidden();

        $this->actingAs($this->teknisi)
            ->get(route('import-export.sql.import'))
            ->assertForbidden();
    }
}
