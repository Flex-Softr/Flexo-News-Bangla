<?php

namespace App\Services;

/**
 * Outgoing email settings that the site owner edits in Admin -> সেটিংস -> ইমেইল.
 * They override the .env mail settings at the moment an email is sent.
 */
class MailConfig
{
    /** true when real emails can leave this server (SMTP filled in, or a non-dummy mailer in .env) */
    public static function ready(): bool
    {
        return filled(setting('mail_host')) || ! in_array(config('mail.default'), ['log', 'array', null], true);
    }

    /** Switch the mailer to the SMTP details saved in settings (no-op when they are empty). */
    public static function apply(): void
    {
        if (blank(setting('mail_host'))) {
            return;
        }
        $enc = setting('mail_encryption') ?: 'ssl';

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => setting('mail_host'),
            'mail.mailers.smtp.port' => (int) (setting('mail_port') ?: 465),
            // "smtps" = implicit SSL (465); "smtp" starts plain and upgrades with STARTTLS (587) when offered
            'mail.mailers.smtp.scheme' => $enc === 'ssl' ? 'smtps' : 'smtp',
            'mail.mailers.smtp.username' => setting('mail_username') ?: null,
            'mail.mailers.smtp.password' => setting('mail_password') ?: null,
            'mail.mailers.smtp.auto_tls' => $enc !== 'none',
        ]);
        if ($from = setting('mail_from_address')) {
            config(['mail.from.address' => $from, 'mail.from.name' => setting('site_name')]);
        } elseif ($user = setting('mail_username')) {
            if (str_contains($user, '@')) {
                config(['mail.from.address' => $user, 'mail.from.name' => setting('site_name')]);
            }
        }
    }
}
