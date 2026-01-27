<?php

namespace Infrastructure\Auth\Factories;

use Infrastructure\Auth\Contracts\PasswordResetChannel;
use Infrastructure\Auth\Contracts\Channels\EmailPasswordResetChannel;
// use Infrastructure\Auth\Contracts\Channels\SmsPasswordResetChannel;
// use Infrastructure\Auth\Contracts\Channels\WhatsappPasswordResetChannel;

use InvalidArgumentException;

class PasswordResetChannelFactory
{
    public static function make(string $channel): PasswordResetChannel
    {
        return match ($channel) {
            'email' => app(EmailPasswordResetChannel::class),
            // 'sms' => app(SmsPasswordResetChannel::class),
            // 'whatsapp' => app(WhatsappPasswordResetChannel::class),
            default => throw new InvalidArgumentException('Invalid channel'),
        };
    }
}
