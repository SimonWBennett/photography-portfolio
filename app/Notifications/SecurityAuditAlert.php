<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class SecurityAuditAlert extends Notification
{
    public function __construct(
        public readonly string $condition,
        public readonly ?int $accountId,
        public readonly int $count,
        public readonly int $windowMinutes,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = $this->accountId === null
            ? "$this->count distinct accounts had recorded suspensions in the last $this->windowMinutes minutes."
            : "Account #$this->accountId had $this->count recorded authorisation denials in the last $this->windowMinutes minutes.";

        return (new MailMessage)
            ->subject('Security audit alert: '.$this->condition)
            ->line($message)
            ->line('Review the security audit records and follow your incident response procedure.');
    }
}
