<?php

namespace Infrastructure\Http;

use Illuminate\Foundation\Validation\ValidatesRequests;
use Optimus\Bruno\LaravelController;
use Optimus\Architect\Architect;

abstract class Controller extends LaravelController
{
    /**
     * Parse data using architect
     * @param  mixed $data
     * @param  array  $options
     * @param  string $key
     * @return mixed
     */
    protected function parseData($data, array $options, $key = null)
    {
        $architect = new Architect();

        $rawData = isset($data['data']) ? $data['data'] : $data;
        $modes = isset($options['modes']) ? $options['modes'] : [];
        return $architect->parseData($rawData, $modes, $key);
    }
}
