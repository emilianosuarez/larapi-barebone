<?php

namespace Api\Users\Exceptions;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class InvalidRoleException extends NotFoundHttpException
{
    public function __construct()
    {
        parent::__construct(__('Some role was not found'));
    }
}
