<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class LoanActivityNotification extends Notification
{
    public function __construct(
        private string $title,
        private string $message,
        private int $loanId,
        private bool $forAdmin = false,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array{title: string, message: string, loan_id: int, for_admin: bool} */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'loan_id' => $this->loanId,
            'for_admin' => $this->forAdmin,
        ];
    }
}
