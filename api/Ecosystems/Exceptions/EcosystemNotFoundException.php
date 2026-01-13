<?php

namespace Api\Ecosystems\Exceptions;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class EcosystemNotFoundException extends NotFoundHttpException
{
    public function __construct()
    {
        parent::__construct('The name was not found.');
    }
}
