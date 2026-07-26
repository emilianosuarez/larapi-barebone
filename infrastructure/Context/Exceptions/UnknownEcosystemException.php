<?php

namespace Infrastructure\Context\Exceptions;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class UnknownEcosystemException extends NotFoundHttpException implements EcosystemResolutionException
{
    public function __construct()
    {
        parent::__construct('Ecosystem not found.');
    }
}
