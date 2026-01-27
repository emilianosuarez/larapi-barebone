<?php

namespace Infrastructure\Mails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PasswordResetMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $token,
        public int $userId,
        public int $expiresMinutes = 10,
    ) {}

    public function build()
    {
        return $this->subject(__('password_reset.subject'))
            ->view('emails.password-reset')
            ->with([
                'token' => $this->token,
                'userId' => $this->expiresMinutes,
                'expiresMinutes' => $this->expiresMinutes,
            ]);
    }
}
