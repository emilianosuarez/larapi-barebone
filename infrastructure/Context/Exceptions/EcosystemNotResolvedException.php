<?php

namespace Infrastructure\Context\Exceptions;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class EcosystemNotResolvedException extends NotFoundHttpException
{
    public function __construct()
    {
        parent::__construct('Ecosystem could not be resolved for this request.');
    }
}
