<?php

namespace App\Services;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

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

    public static function auth(string $state, string $url): MailMessage
    {
        [$subject,$body] = self::render($state);

        return (new MailMessage)->subject($subject)->view('letter', ['company' => DB::table('settings')->find(1), 'preferences' => false] + compact('subject','body','url'));
    }
}
