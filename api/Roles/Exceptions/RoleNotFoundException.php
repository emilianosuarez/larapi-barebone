<?php

namespace Api\Roles\Exceptions;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class RoleNotFoundException extends NotFoundHttpException
{
    public function __construct()
    {
        parent::__construct(__('The role was not found.'));
    }
}
