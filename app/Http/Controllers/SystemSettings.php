<?php

namespace App\Http\Controllers;

use App\Jobs\Backup;
use App\Jobs\Restore;
use App\Services\Finance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SystemSettings
{
    public function handle(Request $r)
    {
        abort_unless($r->user()->role === 'Süper Yönetici', 403);
        $ready = Backup::ready();
        if ($r->isMethod('get')) {
            $settings = DB::table('settings')->find(1);
            $backups = DB::table('backups')->latest('id')->paginate(30);
            $redirects = DB::table('redirects')->orderBy('source')->get();
            $health = ['PHP' => PHP_VERSION, 'Laravel' => app()->version(), 'Bekleyen işler' => DB::table('jobs')->count(), 'Hatalı işler' => DB::table('failed_jobs')->count(), 'Özel depolama' => is_writable(storage_path('app/private')) ? 'Hazır' : 'Yazılamıyor', 'Yedekleme' => $ready ? 'Hazır' : 'Bağlantı bekliyor'];

            return view('system', compact('ready', 'settings', 'backups', 'health', 'redirects'));
        }
        $r->validate(['action' => 'required|in:restore,backup,save,redirect,remove']);
        switch ($r->action) {
            case 'restore':
                $r->validate(['id' => 'required|integer', 'confirm' => 'required|accepted']);
                abort_unless(Restore::ready() && DB::table('backups')->where('id', $r->integer('id'))->whereNotNull('manifest')->where('status', 'Hazır')->exists(), 409);
                Restore::dispatch($r->integer('id'), $r->user()->id);
                Finance::audit($r->user()->id, 'Ayrı ortama geri yükleme #'.$r->integer('id'));

                return back()->with('ok', 'Geri yükleme talebi alındı. Yedek listesinden kontrol edin.');
            case 'backup':
                if (! $ready) {
                    throw ValidationException::withMessages(['backup' => 'Önce yedek dizinini ve bağlantıyı tanımlayın.']);
                }
                Backup::dispatch();
                break;
            case 'save':
                $data = $r->validate(['home_title' => 'nullable|string|max:150', 'home_meta' => 'nullable|string|max:250', 'keep_days' => 'nullable|integer|min:7|max:3650', 'verification' => 'nullable|alpha_dash:ascii|max:160']);
                foreach (['maintenance', 'daily_backup', 'sales_enabled', 'guest_orders', 'registration'] as $key) {
                    $data[$key] = $r->boolean($key);
                }
                if (! $ready && $data['daily_backup']) {
                    throw ValidationException::withMessages(['backup' => 'Önce yedekleme bağlantısını yapılandırın.']);
                }
                DB::table('settings')->where('id', 1)->update($data);
                break;
            case 'redirect':
                $v = $r->validate(['source' => ['required', 'regex:~^[a-z0-9_-]+(?:/[a-z0-9_-]+)*$~D', 'max:200', 'unique:redirects'], 'destination' => ['required', 'different:source', 'regex:~^(katalog|iletisim|(?:urun|bilgi|marka|kategori)/[a-z0-9_-]+)$~D', 'max:210']]);
                if (DB::table('redirects')->where('destination', $v['source'])->orWhere('source', $v['destination'])->exists()) {
                    throw ValidationException::withMessages(['source' => 'Yönlendirme zincirine izin verilmez.']);
                }
                DB::table('redirects')->insert($v);
                break;
            case 'remove':DB::table('redirects')->where('id', $r->integer('id'))->delete();
                break;
        }
        Finance::audit($r->user()->id, 'Sistem işlemi · '.$r->action);

        return back()->with('ok', $r->action === 'backup' ? 'Yedekleme kuyruğa alındı.' : 'Kaydedildi.');
    }
}
