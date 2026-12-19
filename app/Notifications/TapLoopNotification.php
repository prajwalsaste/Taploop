<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TapLoopNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $category,
        public readonly string $title,
        public readonly string $message,
        public readonly ?string $actionUrl = null,
        public readonly ?string $actionLabel = null,
        public readonly array $meta = [],
        public readonly bool $sendEmail = false,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $channels = ['database'];

        $mailHost = (string) config('mail.mailers.smtp.host', '');
        $mailer = (string) config('mail.default', 'log');
        $email = (string) ($notifiable->email ?? '');

        $isConfiguredMail = in_array($mailer, ['smtp', 'sendmail', 'ses', 'postmark', 'resend'], true)
            && $mailHost !== ''
            && ! str_contains($mailHost, 'example.com')
            && $email !== ''
            && ! str_ends_with($email, '@wallet.taploop.local');

        if ($this->sendEmail && $isConfiguredMail) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->title . ' — TapLoop')
            ->greeting('Hello ' . ($notifiable->name ?? 'there') . ',')
            ->line($this->message);

        if ($this->actionUrl && $this->actionLabel) {
            $mail->action($this->actionLabel, $this->actionUrl);
        }

        return $mail->line('Thank you for using TapLoop.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'category' => $this->category,
            'title' => $this->title,
            'message' => $this->message,
            'action_url' => $this->actionUrl,
            'action_label' => $this->actionLabel,
            'meta' => $this->meta,
        ];
    }
}
