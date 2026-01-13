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

    // public function create(array $data): Ecosystem
    // {
    //     $ecosystem = $this->getModel();

    //     $ecosystem->fill($data);
    //     $ecosystem->save();

    //     return $ecosystem;
    // }
}
