<?php

namespace App\Jobs;

use App\Services\Communications;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;

class Restore implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 1800;

    public int $uniqueFor = 3600;

    public function __construct(public int $id, public int $admin) {}

    public static function ready(): bool
    {
        $db = config('hicret.restore_database');
        $cnf = config('hicret.restore_cnf');

        return Backup::ready() && $db && $db !== DB::connection()->getDatabaseName() && $cnf && is_file($cnf) && realpath($cnf) !== realpath(config('hicret.mysql_cnf')) && ! str_starts_with(realpath($cnf), base_path().'/') && ! (fileperms($cnf) & 0077);
    }

    public function handle(): void
    {
        $b = DB::table('backups')->where('status', 'Hazır')->whereNotNull('manifest')->find($this->id);
        if (! $b || ! self::ready() || ! DB::table('users')->where('role', 'Süper Yönetici')->where('id', $this->admin)->exists()) {
            throw new \RuntimeException('Geri yükleme yetkisi veya hedefi geçersiz.');
        }
        $record = DB::table('backups')->where('id', $this->id);
        $record->update(['restore_state' => 'Kontrol ediliyor']);
        $result = Process::path(base_path())->timeout(1750)->env([
            'BACKUP_DIR' => config('hicret.backup_dir'), 'RESTORE_CNF' => config('hicret.restore_cnf'), 'RESTORE_DATABASE' => config('hicret.restore_database'), 'MYSQL_DATABASE' => DB::connection()->getDatabaseName(), 'FOLDER' => $b->folder, 'MANIFEST' => $b->manifest])->run(['bash', 'restore.sh']);
        if (! $result->successful()) {
            throw new \RuntimeException('Geri yükleme başarısız. Hedef ve bütünlük kontrollerini inceleyin.');
        }
        $record->update(['restore_state' => 'Ayrı kopya hazır · '.trim($result->output())]);
    }

    public function failed(?\Throwable $e): void
    {
        DB::table('backups')->where('id', $this->id)->update(['restore_state' => 'Geri yükleme başarısız']);
        Communications::alert('Geri yükleme başarısız', '/panel/sistem');
    }
}
