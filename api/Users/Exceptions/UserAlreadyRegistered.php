<?php

namespace Api\Users\Exceptions;

use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class UserAlreadyRegistered extends ConflictHttpException
{
    public function __construct()
    {
        parent::__construct(__('The email is already registered'));
    }
}
