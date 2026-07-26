<?php

namespace Infrastructure\Context\Exceptions;

use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

class MissingEcosystemIdentifierException extends BadRequestHttpException implements EcosystemResolutionException
{
    public function __construct()
    {
        parent::__construct('Ecosystem identifier is required (ecosystem-id or ecosystem-name header).');
    }
}
