<?php

namespace App\Jobs;

use App\Services\Communications;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Throwable;

class Backup implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 1800;

    public int $tries = 1;

    public int $uniqueFor = 3600;

    public static function ready(): bool
    {
        $root = config('hicret.backup_dir');
        $client = config('hicret.mysql_cnf');

        return $root && $client && str_starts_with($root, '/') && str_starts_with($client, '/') && is_readable($client) && ! (fileperms($client) & 0077) && ! str_starts_with(realpath($client), public_path().'/') && config('database.default') === 'mysql';
    }

    public function handle(): void
    {
        if (! self::ready()) {
            throw new \RuntimeException('Yedekleme yapılandırılmadı.');
        }
        $id = DB::table('backups')->insertGetId(['status' => 'Çalışıyor', 'created_at' => now(), 'updated_at' => now()]);
        try {
            $result = Process::path(base_path())->timeout(1750)->env(['BACKUP_DIR' => config('hicret.backup_dir'), 'MYSQL_CNF' => config('hicret.mysql_cnf'), 'MYSQL_DATABASE' => DB::connection()->getDatabaseName()])->run(['bash', 'backup.sh']);
            if (! $result->successful()) {
                throw new \RuntimeException('Yedek oluşturulamadı.');
            }
            $dir = trim($result->output());
            if (realpath(dirname($dir)) !== realpath(config('hicret.backup_dir')) || ! is_file($dir.'/checksums')) {
                throw new \RuntimeException('Yedek yolu doğrulanamadı.');
            }
            $bytes = filesize($dir.'/data.sql.gz') + filesize($dir.'/site.tar.gz');
            DB::table('backups')->where('id', $id)->update(['status' => 'Hazır', 'folder' => basename($dir), 'bytes' => $bytes, 'manifest' => hash_file('sha256', $dir.'/checksums'), 'updated_at' => now()]);
        } catch (Throwable $e) {
            DB::table('backups')->where('id', $id)->update(['status' => 'Hata', 'updated_at' => now()]);
            Communications::alert('Yedekleme başarısız', '/panel/sistem');
            throw $e;
        }
        $days = DB::table('settings')->value('keep_days');
        if (! $days || $days < 7) {
            return;
        }
        $root = realpath(config('hicret.backup_dir'));
        foreach (DB::table('backups')->where('status', 'Hazır')->where('created_at', '<', now()->subDays($days))->get() as $old) {
            if (! preg_match('/^\d{8}-\d{6}-[a-zA-Z0-9]{4}$/D', $old->folder ?? '')) {
                continue;
            }
            $path = $root.'/'.$old->folder;
            if (realpath($path) !== $path || ! is_file($path.'/checksums')) {
                continue;
            }
            foreach (['site.tar.gz', 'data.sql.gz', 'checksums'] as $file) {
                if (is_file("$path/$file") && ! is_link("$path/$file")) {
                    unlink("$path/$file");
                }
            }
            if (count(scandir($path)) === 2) {
                rmdir($path);
            }
            DB::table('backups')->where('id', $old->id)->update(['status' => 'Süresi doldu', 'updated_at' => now()]);
        }
    }
}
