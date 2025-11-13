<?php

namespace App\Services;

use App\Mail\CommunicationMail;
use App\Models\CommunicationSetting;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;

class EmailService
{
    protected array $settings = [];

    public function __construct()
    {
        $this->settings = CommunicationSetting::getChannelSettings('email');
    }

    /**
     * Determine if email channel is enabled.
     */
    public function isEnabled(): bool
    {
        $enabled = $this->settings['enabled'] ?? '1';

        return in_array($enabled, [true, 'true', '1', 1], true);
    }

    /**
     * Send mail using dynamically configured SMTP settings.
     *
     * @throws InvalidArgumentException
     */
    public function send(string $to, string $subject, string $htmlBody): void
    {
        if (empty($to)) {
            throw new InvalidArgumentException('Recipient email address is required.');
        }

        $mailer = $this->prepareMailer();

        Mail::mailer($mailer)->to($to)->send(new CommunicationMail($subject, $htmlBody));
    }

    /**
     * Prepare dynamic mailer configuration using stored channel settings.
     */
    protected function prepareMailer(): string
    {
        $driver = $this->settings['driver'] ?? config('mail.default', 'smtp');
        $transport = $driver === 'smtp' ? 'smtp' : $driver;

        $host = $this->settings['host'] ?? config('mail.mailers.smtp.host');
        $port = $this->settings['port'] ?? config('mail.mailers.smtp.port', 587);
        $encryption = $this->settings['encryption'] ?? config('mail.mailers.smtp.encryption');
        $username = $this->settings['username'] ?? config('mail.mailers.smtp.username');
        $password = $this->settings['password'] ?? config('mail.mailers.smtp.password');
        $fromAddress = $this->settings['from_address'] ?? config('mail.from.address');
        $fromName = $this->settings['from_name'] ?? config('mail.from.name');

        $mailerName = 'communication_dynamic';

        Config::set("mail.mailers.$mailerName", [
            'transport' => $transport,
            'host' => $host,
            'port' => is_numeric($port) ? (int) $port : $port,
            'encryption' => $this->normaliseEncryption($encryption),
            'username' => $username ?: null,
            'password' => $password ?: null,
            'timeout' => null,
            'auth_mode' => null,
        ]);

        if ($fromAddress) {
            Config::set('mail.from.address', $fromAddress);
        }

        if ($fromName) {
            Config::set('mail.from.name', $fromName);
        }

        return $mailerName;
    }

    protected function normaliseEncryption($value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        if ($value === '' || strtolower($value) === 'null' || strtolower($value) === 'none') {
            return null;
        }

        return $value;
    }
}

