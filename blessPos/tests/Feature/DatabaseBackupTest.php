<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PDO;
use Tests\TestCase;

class DatabaseBackupTest extends TestCase
{
    public function test_sqlite_database_backup_is_written_as_a_gzip_file(): void
    {
        $directory = storage_path('framework/testing/db-backup-'.Str::random(12));
        File::ensureDirectoryExists($directory);
        $databasePath = $directory.DIRECTORY_SEPARATOR.'source.sqlite';
        $pdo = new PDO('sqlite:'.$databasePath);
        $pdo->exec('CREATE TABLE backup_probe (value TEXT)');
        $pdo->exec("INSERT INTO backup_probe (value) VALUES ('backup-test')");
        unset($pdo);

        config([
            'database.default' => 'backup_test',
            'database.connections.backup_test' => [
                'driver' => 'sqlite',
                'database' => $databasePath,
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'backup.path' => $directory.DIRECTORY_SEPARATOR.'backups',
        ]);
        DB::purge('backup_test');

        try {
            $this->assertSame(0, Artisan::call('db:backup'));
            $files = File::files(config('backup.path'));
            $this->assertCount(1, $files);
            $contents = gzdecode(file_get_contents($files[0]->getPathname()));
            $this->assertIsString($contents);
            $this->assertSame('SQLite format 3', substr($contents, 0, 15));
            $this->assertStringContainsString('backup-test', $contents);
        } finally {
            DB::purge('backup_test');
            File::deleteDirectory($directory);
        }
    }
}
