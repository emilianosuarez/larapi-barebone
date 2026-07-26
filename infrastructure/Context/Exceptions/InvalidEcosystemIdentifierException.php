<?php

namespace Infrastructure\Context\Exceptions;

use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

class InvalidEcosystemIdentifierException extends BadRequestHttpException implements EcosystemResolutionException
{
    public function __construct()
    {
        parent::__construct('Ecosystem identifier is malformed.');
    }
}
