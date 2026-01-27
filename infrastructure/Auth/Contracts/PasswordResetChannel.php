<?php

namespace Infrastructure\Auth\Contracts;

use Api\Users\Models\User;

interface PasswordResetChannel
{
    public function send(User $user, string $token): void;
}
