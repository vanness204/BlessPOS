<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Exception\ProcessStartFailedException;
use Symfony\Component\Process\Process;

class BackupDatabase extends Command
{
    protected $signature = 'db:backup';

    protected $description = 'Create a compressed backup of the configured database.';

    public function handle(): int
    {
        $connection = DB::connection();
        $config = $connection->getConfig();
        $driver = $connection->getDriverName();
        if (! in_array($driver, ['sqlite', 'mysql', 'mariadb'], true)) {
            $this->error("Backup tidak mendukung driver database [{$driver}].");

            return self::FAILURE;
        }
        $extension = in_array($driver, ['mysql', 'mariadb'], true) ? 'sql' : 'sqlite';
        $contents = match ($driver) {
            'sqlite' => $this->sqliteContents($connection->getDatabaseName()),
            'mysql', 'mariadb' => $this->mysqlContents($config, $connection->getDatabaseName()),
            default => null,
        };

        if ($contents === null) {
            return self::FAILURE;
        }

        $compressed = gzencode($contents, 9);
        if ($compressed === false) {
            $this->error('Database berhasil dibaca tetapi gagal dikompresi.');

            return self::FAILURE;
        }

        $directory = config('backup.path');
        File::ensureDirectoryExists($directory);
        $path = $directory.DIRECTORY_SEPARATOR
            .'blesspos_'.now()->format('Ymd_His').'_'.bin2hex(random_bytes(3)).'.'.$extension.'.gz';
        if (file_put_contents($path, $compressed, LOCK_EX) === false) {
            $this->error('Gagal menulis file backup. Periksa izin direktori backup.');

            return self::FAILURE;
        }

        $this->info("Backup berhasil dibuat: {$path}");

        return self::SUCCESS;
    }

    private function sqliteContents(string $databasePath): ?string
    {
        if ($databasePath === ':memory:' || ! is_file($databasePath)) {
            $this->error('Database SQLite harus berupa file yang sudah tersedia.');

            return null;
        }

        $contents = file_get_contents($databasePath);
        if ($contents === false) {
            $this->error('File database SQLite tidak dapat dibaca.');

            return null;
        }

        return $contents;
    }

    private function mysqlContents(array $config, string $databaseName): ?string
    {
        if ($databaseName === '') {
            $this->error('Nama database MySQL belum dikonfigurasi.');

            return null;
        }

        $command = [
            config('backup.mysql_dump_binary', 'mysqldump'),
            '--single-transaction',
            '--routines',
            '--triggers',
            '--host='.($config['host'] ?? '127.0.0.1'),
            '--port='.($config['port'] ?? 3306),
            '--user='.($config['username'] ?? ''),
            $databaseName,
        ];
        $process = new Process(
            $command,
            null,
            ['MYSQL_PWD' => (string) ($config['password'] ?? '')]
        );
        $process->setTimeout(600);

        try {
            $exitCode = $process->run();
        } catch (ProcessStartFailedException $exception) {
            $this->error('Utilitas mysqldump tidak tersedia: '.$exception->getMessage());

            return null;
        }

        if ($exitCode !== 0) {
            $this->error(trim($process->getErrorOutput()) ?: 'mysqldump gagal membuat backup.');

            return null;
        }

        return $process->getOutput();
    }
}
