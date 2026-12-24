<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Finance
{
    const ROLES = ['Süper Yönetici', 'Muhasebe Yetkilisi'];

    public static function audit(int $actor, string $event): void
    {
        DB::table('audit')->insert(compact('actor', 'event') + ['created_at' => now()]);
    }

    public static function iban(string $input): string
    {
        $iban = strtoupper(preg_replace('/\s+/', '', $input));
        if (! preg_match('/^TR[0-9]{24}$/D', $iban) || bcmod(substr($iban, 4).'2927'.substr($iban, 2, 2), '97', 0) !== '1') {
            throw ValidationException::withMessages(['iban' => 'IBAN geçersiz.']);
        }

        return $iban;
    }

    public static function close(): void
    {
        DB::table('switches')->where('closed', false)->update(['closed' => true]);
    }

    public function command(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $action = $data['action'];
            $s = DB::table('settings')->lockForUpdate()->find(1);
            if ($action === 'ping') {
                if (! $s->last_ping || $s->last_ping < now()->subMinute()->toDateTimeString()) {
                    DB::table('settings')->where('id', 1)->update(['last_ping' => now()]);
                }

                return ['ok' => true, 'group' => $s->chat ?? ''];
            }
            $deny = ['ok' => false];
            $users = DB::table('users')->whereIn('role', self::ROLES)->whereNotNull('phone')->lockForUpdate()->pluck('id', 'phone')->all();
            $phone = $data['phone'] ?? '';
            if (! isset($users[$phone])) {
                return $deny;
            }
            if ($action === 'grup') {
                return ['ok' => true];
            }
            $members = explode(',', $data['members'] ?? '');
            if (! $s->chat || $s->chat !== ($data['group'] ?? '') || array_diff($members, array_keys($users)) || ! in_array($phone, $members, true)) {
                return $deny;
            }
            $actor = $users[$phone];
            $arg = $data['arg'] ?? '';
            $reply = fn ($message) => ['ok' => true, 'message' => "Hicret · $message"];
            if ($action === 'durum') {
                return $reply('Bağlantı aktif.');
            }
            $banks = DB::table('banks')->where('approved', true)->lockForUpdate();
            if ($action === 'hesap') {
                try {
                    $iban = self::iban($arg);
                } catch (ValidationException) {
                    return $reply('IBAN geçersiz.');
                }
                $b = $banks->where('iban', $iban)->first();
                if (! $b || $b->id === $s->bank_id) {
                    return $reply('Hesap zaten aktif veya doğrulanmamış.');
                }
                self::close();
                $code = bin2hex(random_bytes(6));
                DB::table('switches')->insert(['code' => $code, 'bank_id' => $b->id, 'requester' => $actor, 'created_at' => now()]);
                self::audit($actor, "Hesap talebi #$b->id");

                return $reply("$b->holder · $b->bank · $b->iban\n5 dakika içinde bu mesaja Onay yazıp yanıtlayın. Talep $code");
            }
            if ($action !== 'onay') {
                return $deny;
            }
            $change = DB::table('switches')->where('closed', false)->where('code', $arg)->where('created_at', '>', now()->subMinutes(5))->lockForUpdate()->first();
            if (! $change || ! in_array($change->requester, $users, true) || ! $banks->find($change->bank_id)) {
                return $reply('Talep geçersiz veya süresi dolmuş.');
            }
            DB::table('settings')->where('id', 1)->update(['bank_id' => $change->bank_id]);
            DB::table('switches')->where('id', $change->id)->update(['closed' => true, 'approver' => $actor]);
            self::audit($actor, "Aktif hesap #$s->bank_id → #$change->bank_id");

            return $reply('Hesap etkinleştirildi.');
        });
    }
}
