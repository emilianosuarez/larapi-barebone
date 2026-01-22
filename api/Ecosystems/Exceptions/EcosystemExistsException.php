<?php

namespace Api\Ecosystems\Exceptions;

use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class EcosystemExistsException extends ConflictHttpException
{
    public function __construct()
    {
        parent::__construct(__('The ecosystem already exists.'));
    }
}
