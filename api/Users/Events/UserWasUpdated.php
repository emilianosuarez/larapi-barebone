<?php

namespace Api\Users\Events;

use Infrastructure\Events\Event;
use Infrastructure\Auth\User;

class UserWasUpdated extends Event
{
    public $user;

    public function __construct(User $user)
    {
        $this->user = $user;
    }
}
