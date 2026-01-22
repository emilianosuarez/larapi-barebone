<?php

namespace Api\Ecosystems\Repositories;

use Api\Ecosystems\Models\Ecosystem;
use Infrastructure\Database\Eloquent\BaseRepository;

class EcosystemRepository extends BaseRepository
{
    protected function getModel()
    {
        return new Ecosystem();
    }

    public function getByName($name)
    {
        return $this->getModel()->where('name', $name)->first();
    }
}
