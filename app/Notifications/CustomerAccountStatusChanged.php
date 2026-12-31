<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CustomerAccountStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public User $user,
        public bool $isActive,
    ) {
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $storeName = (string) config('app.name');

        if ($this->isActive) {
            return (new MailMessage)
                ->subject("Your {$storeName} account has been reactivated")
                ->line("Hello {$this->user->name},")
                ->line('Your account has been reactivated. You can now sign in again.')
                ->action('Sign in', route('login'));
        }

        return (new MailMessage)
            ->subject("Your {$storeName} account has been deactivated")
            ->line("Hello {$this->user->name},")
            ->line('Your account has been deactivated and active sessions have been signed out.')
            ->line('If you believe this was a mistake, please contact store support.');
    }
}
