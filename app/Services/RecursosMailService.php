<?php

namespace App\Services;

use App\Mail\PurchaseConfirmedMail;
use App\Models\Order;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class RecursosMailService
{
    public function getMailSettings(): array
    {
        $cfg = [
            'notify_payments' => true,
            'mail_from_address' => 'notificaciones@pachabol.com',
            'mail_from_name' => 'Pachabol - Notificaciones',
            'mail_notify_recipient' => 'notificaciones@pachabol.com',
            'mail_host' => '',
            'mail_port' => 465,
            'mail_encryption' => 'ssl',
            'mail_username' => '',
            'mail_password' => '',
        ];

        $dashDb = trim((string) config('database.connections.pachadash_mysql.database', ''));
        if ($dashDb !== '' && !app()->runningUnitTests()) {
            try {
                $rows = DB::connection('pachadash_mysql')
                    ->table('system_settings')
                    ->where('group', 'notifications_mail')
                    ->pluck('value', 'key')
                    ->toArray();

                if (!empty($rows)) {
                    $cfg['notify_payments'] = ($rows['notify_payments'] ?? '1') === '1';
                    $cfg['mail_from_address'] = (string) ($rows['mail_from_address'] ?? $cfg['mail_from_address']);
                    $cfg['mail_from_name'] = (string) ($rows['mail_from_name'] ?? $cfg['mail_from_name']);
                    $cfg['mail_notify_recipient'] = (string) ($rows['mail_notify_recipient'] ?? '');
                    $cfg['mail_host'] = (string) ($rows['mail_host'] ?? '');
                    $cfg['mail_port'] = (int) ($rows['mail_port'] ?? 465);
                    $cfg['mail_encryption'] = (string) ($rows['mail_encryption'] ?? 'ssl');
                    $cfg['mail_username'] = (string) ($rows['mail_username'] ?? '');
                    $cfg['mail_password'] = (string) ($rows['mail_password'] ?? '');
                }
            } catch (\Throwable $e) {
                // Silenciar si la BD central no responde
            }
        }

        return $cfg;
    }

    public function sendPurchaseConfirmation(Order $order, bool $force = false): bool
    {
        if (!$force && $order->confirmation_email_sent_at !== null) {
            return false;
        }

        if (!filter_var($order->billing_email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $cfg = $this->getMailSettings();
        $fromAddr = $cfg['mail_from_address'] ?: 'notificaciones@pachabol.com';
        $fromName = $cfg['mail_from_name'] ?: 'Pachabol - Notificaciones';
        $perfilUrl = url('/mi-perfil');

        if (!app()->runningUnitTests()) {
            if (empty($cfg['mail_host']) || empty($cfg['mail_username']) || empty($cfg['mail_password'])) {
                Log::info('RecursosMailService: SMTP en BD pendiente de credenciales, omitiendo envío real.', [
                    'order_id' => $order->id,
                ]);
                return false;
            }

            $isSsl = ($cfg['mail_encryption'] === 'ssl' || (int) $cfg['mail_port'] === 465);
            Config::set('mail.default', 'smtp');
            Config::set('mail.mailers.smtp.transport', 'smtp');
            Config::set('mail.mailers.smtp.scheme', $isSsl ? 'smtps' : null);
            Config::set('mail.mailers.smtp.host', $cfg['mail_host']);
            Config::set('mail.mailers.smtp.port', (int) $cfg['mail_port']);
            Config::set('mail.mailers.smtp.username', $cfg['mail_username']);
            Config::set('mail.mailers.smtp.password', $cfg['mail_password']);
            Config::set('mail.mailers.smtp.verify_peer', false);
            Config::set('mail.from.address', $fromAddr);
            Config::set('mail.from.name', $fromName);
            Mail::purge('smtp');
        }

        try {
            $mailable = new PurchaseConfirmedMail($order, $fromAddr, $fromName, $perfilUrl);
            Mail::to($order->billing_email)->send($mailable);

            if (!empty($cfg['notify_payments']) && !empty($cfg['mail_notify_recipient'])
                && filter_var($cfg['mail_notify_recipient'], FILTER_VALIDATE_EMAIL)
                && strtolower($cfg['mail_notify_recipient']) !== strtolower($order->billing_email)) {
                Mail::to($cfg['mail_notify_recipient'])->send(new PurchaseConfirmedMail($order, $fromAddr, $fromName, $perfilUrl));
            }

            $order->update(['confirmation_email_sent_at' => now()]);
            return true;
        } catch (\Throwable $e) {
            Log::warning('RecursosMailService: Error enviando correo de confirmación: ' . $e->getMessage(), [
                'order_id' => $order->id,
            ]);
            return false;
        }
    }
}
