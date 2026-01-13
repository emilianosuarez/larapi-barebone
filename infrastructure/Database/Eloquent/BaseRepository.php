<?php

namespace Infrastructure\Database\Eloquent;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Optimus\Genie\Repository;
use Illuminate\Support\Facades\DB;

abstract class BaseRepository extends Repository
{
    /**
     * Get all resources
     * @param  array $options
     * @return Collection
     */
    public function get(array $options = [])
    {
        $query = $this->createBaseBuilder($options);
        return $this->getResponse($query, $options);
    }

    protected function getResponse($query, $options)
    {
        $limit = isset($options['limit']) ? $options['limit'] : null;
        $paginator = $query->paginate($limit);

        return [
            'data' => $paginator->items(),
            'pagination' => [
                'total' => $paginator->total(),
                'limit' => $paginator->perPage(),
                'page'  => $paginator->currentPage(),
            ],
        ];
    }

    public function create(array $data)
    {
        $model = $this->getModel();
        $model->fill($data);
        $model->save();
        return $model;
    }

    public function update(Model $model, array $data): Model
    {
        $model->fill($data);
        $model->save();
        return $model;
    }
}
