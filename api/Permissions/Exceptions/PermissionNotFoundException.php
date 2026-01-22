<?php

namespace Api\Permissions\Exceptions;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PermissionNotFoundException extends NotFoundHttpException
{
    public function __construct()
    {
        parent::__construct(__('The permission was not found.'));
    }
}
