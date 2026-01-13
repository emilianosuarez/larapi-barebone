<?php

namespace Api\Ecosystems\Events;

use Api\Ecosystems\Models\Ecosystem;
use Infrastructure\Events\Event;

class EcosystemWasCreated extends Event
{
    public $ecosystem;

    public function __construct(Ecosystem $ecosystem)
    {
        $this->ecosystem = $ecosystem;
    }
}
