<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BankAccountChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $tenantName,
        public string $bankName,
        public string $maskedAccount,
        public string $accountName,
        public string $changedBy,
        public bool $isFirstAccount,
        public int $holdHours,
        public string $ip,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->view(['html' => 'mail.notification-inline', 'text' => 'mail.notification-text'])
            ->subject('Rekening pencairan '.$this->tenantName.' '.($this->isFirstAccount ? 'ditambahkan' : 'diubah'))
            ->greeting('Halo '.$notifiable->name.',')
            ->line('Rekening pencairan saldo untuk '.$this->tenantName.' baru saja '.($this->isFirstAccount ? 'ditambahkan' : 'diubah').' oleh '.$this->changedBy.'.')
            ->line('Rekening tujuan sekarang: '.$this->bankName.' '.$this->maskedAccount.' a.n. '.$this->accountName.'.');

        if (! $this->isFirstAccount) {
            $message->line('Demi keamanan, penarikan saldo ditahan selama '.$this->holdHours.' jam sejak perubahan ini.');
        }

        $message->line('Jika Anda tidak melakukan perubahan ini, segera ganti password akun GrowPOS Anda dan hubungi dukungan GrowPOS.')
            ->action('Buka Keuangan', route('finance.index'))
            ->salutation("Salam hangat,\nTim GrowPOS");

        $message->viewData = [
            'preheader' => 'Perubahan rekening pencairan saldo toko Anda',
            'securityInfo' => [
                'time' => now()->translatedFormat('d M Y, H:i').' WIB',
                'ip' => $this->ip,
                'device' => '-',
            ],
        ];

        return $message;
    }
}
