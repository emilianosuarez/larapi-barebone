<?php

namespace Infrastructure\Auth\Contracts\Channels;

use Infrastructure\Auth\Contracts\PasswordResetChannel;
use Api\Users\Models\User;
use Illuminate\Support\Facades\Mail;
use Infrastructure\Mails\PasswordResetMail;

class EmailPasswordResetChannel implements PasswordResetChannel
{
    public function send(User $user, string $token): void
    {
        $locale = config('app.locale');
        // TODO: get the "locale" from the user
        // $locale = $user->locale ?? config('app.locale');

        Mail::to($user->email)->locale($locale)->queue(
            new PasswordResetMail($token, $user->id)
        );
    }
}
