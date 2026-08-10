<?php

namespace Api\Ecosystems\Controllers;

use Illuminate\Http\Request;
use Infrastructure\Http\Controller;
use Infrastructure\Transformers\Json;
use Api\Ecosystems\Requests\CreateEcosystemRequest;
use Api\Ecosystems\Services\EcosystemService;
use OpenApi\Attributes as OA;

class EcosystemController extends Controller
{
    private $ecosystemService;

    public function __construct(EcosystemService $ecosystemService)
    {
        $this->ecosystemService = $ecosystemService;
    }

    #[OA\Get(
        path: "/ecosystems",
        tags: ["ecosystems"],
        summary: "List all Ecosystems",
        parameters: [
            new OA\Parameter(
                name: "filters",
                in: "query",
                schema: new OA\Schema(type: "string"),
            ),
        ],
        security: [
            ["oauth2_security" => []],
        ],
        responses: [
            new OA\Response(response: 200, description: "OK"),
            new OA\Response(response: 401, description: "Unauthorized"),
        ],
    )]
    public function getAll()
    {
        $resourceOptions = $this->parseResourceOptions();

        $data = $this->ecosystemService->getAll($resourceOptions);
        $parsedData = $this->parseData($data, $resourceOptions);

        return Json::response($parsedData, 200, $data['pagination']);
    }

    #[OA\Get(
        path: "/ecosystems/{id}",
        tags: ["ecosystems"],
        summary: "Fetch an Ecosystem",
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "integer"),
                description: "Ecosystem ID",
            ),
            new OA\Parameter(
                name: "filters",
                in: "query",
                schema: new OA\Schema(type: "string"),
            ),
        ],
        security: [
            ["oauth2_security" => []],
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "OK",
                content: new OA\JsonContent(ref: "#/components/schemas/Ecosystem"),
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
            new OA\Response(response: 404, description: "Not found"),
        ],
    )]
    public function getById($ecosystemId)
    {
        $resourceOptions = $this->parseResourceOptions();

        $data = $this->ecosystemService->getById($ecosystemId, $resourceOptions);
        $parsedData = $this->parseData($data, $resourceOptions);

        return Json::response($parsedData);
    }

    #[OA\Post(
        path: "/ecosystems",
        tags: ["ecosystems"],
        summary: "Create an Ecosystem",
        requestBody: new OA\RequestBody(
            description: "Ecosystem object",
            content: new OA\JsonContent(ref: "#/components/schemas/Ecosystem"),
        ),
        security: [
            ["oauth2_security" => []],
        ],
        responses: [
            new OA\Response(response: 201, description: "Created"),
            new OA\Response(response: 401, description: "Unauthorized"),
            new OA\Response(response: 422, description: "Data validation error"),
        ],
    )]
    public function create(CreateEcosystemRequest $request)
    {
        $data = $request->all();
        return Json::response($this->ecosystemService->create($data), 201);
    }

    #[OA\Patch(
        path: "/ecosystems/{id}",
        tags: ["ecosystems"],
        summary: "Update an Ecosystem",
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "integer"),
                description: "Ecosystem ID",
            ),
        ],
        requestBody: new OA\RequestBody(
            description: "Ecosystem object",
            content: new OA\JsonContent(ref: "#/components/schemas/Ecosystem"),
        ),
        security: [
            ["oauth2_security" => []],
        ],
        responses: [
            new OA\Response(response: 204, description: "Updated"),
            new OA\Response(response: 401, description: "Unauthorized"),
            new OA\Response(response: 422, description: "Data validation error"),
        ],
    )]
    public function update($ecosystemId, Request $request)
    {
        $data = $request->all();
        return Json::response($this->ecosystemService->update($ecosystemId, $data));
    }

    #[OA\Delete(
        path: "/ecosystems/{id}",
        tags: ["ecosystems"],
        summary: "Delete an Ecosystem",
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "integer"),
                description: "Ecosystem ID",
            ),
        ],
        security: [
            ["oauth2_security" => []],
        ],
        responses: [
            new OA\Response(
                response: 204,
                description: "Delete an Ecosystem",
                content: new OA\JsonContent(ref: "#/components/schemas/Ecosystem"),
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
        ],
    )]
    public function delete($ecosystemId)
    {
        return Json::response($this->ecosystemService->delete($ecosystemId));
    }
}
