<?php

namespace App\Services;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class Letters
{
    public static function render(string $state, array $vars = []): array
    {
        $template = DB::table('templates')->where('state', $state)->firstOrFail();

        return [str_replace(["\n", "\r"], ' ', strtr($template->subject, $vars)), strtr($template->body, $vars)];
    }

    public static function send(string $email, string $state, string $url, array $vars = [], bool $preferences = false): void
    {
        [$subject,$body] = self::render($state, $vars);
        self::deliver($email, $subject, $body, $url, $preferences);
    }

    public static function deliver(string $email, string $subject, string $body, string $url, bool $preferences): void
    {
        $company = DB::table('settings')->find(1);
        Mail::send('letter', compact('company', 'subject', 'body', 'url', 'preferences'), fn ($m) => $m->to($email)->subject($subject));
    }

    public static function attempt(string $purpose, callable $send): bool
    {
        try {
            $send();

            return true;
        } catch (TransportExceptionInterface $e) {
            Communications::alert("E-posta gönderilemedi · $purpose", '/panel/bildirim?bolum=test');

            return false;
        }
    }

    public static function auth(string $state, string $url, ?string $code = null): MailMessage
    {
        [$subject,$body] = self::render($state);

        if ($code) {
            $body .= "\n\nDoğrulama kodunuz: ".$code."\nKod 10 dakika geçerlidir. Hesabım sayfasında kodu girin veya aşağıdaki bağlantıyı açın. Kodu kimseyle paylaşmayın.";
        }

        return (new MailMessage)->subject($subject)->view('letter', ['company' => DB::table('settings')->find(1), 'preferences' => false] + compact('subject', 'body', 'url'));
    }
}
