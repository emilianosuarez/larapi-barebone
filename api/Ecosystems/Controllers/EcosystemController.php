<?php

namespace Api\Ecosystems\Controllers;

use Illuminate\Http\Request;
use Infrastructure\Http\Controller;
use Infrastructure\Transformers\Json;
use Api\Ecosystems\Requests\CreateEcosystemRequest;
use Api\Ecosystems\Services\EcosystemService;

class EcosystemController extends Controller
{
    private $ecosystemService;

    public function __construct(EcosystemService $ecosystemService)
    {
        $this->ecosystemService = $ecosystemService;
    }

    public function getAll()
    {
        $resourceOptions = $this->parseResourceOptions();

        $data = $this->ecosystemService->getAll($resourceOptions);
        $parsedData = $this->parseData($data, $resourceOptions);

        return Json::response($parsedData, 200, $data['pagination']);
    }

    public function getById($ecosystemId)
    {
        $resourceOptions = $this->parseResourceOptions();

        $data = $this->ecosystemService->getById($ecosystemId, $resourceOptions);
        $parsedData = $this->parseData($data, $resourceOptions);

        return Json::response($parsedData);
    }

    public function create(CreateEcosystemRequest $request)
    {
        $data = $request->all();
        return Json::response($this->ecosystemService->create($data), 201);
    }

    public function update($ecosystemId, Request $request)
    {
        $data = $request->all();
        return Json::response($this->ecosystemService->update($ecosystemId, $data));
    }

    public function delete($ecosystemId)
    {
        return Json::response($this->ecosystemService->delete($ecosystemId));
    }
}
