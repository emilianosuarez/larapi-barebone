<?php

namespace Api\Permissions\Controllers;

use Illuminate\Http\Request;
use Infrastructure\Http\Controller;
use Infrastructure\Transformers\Json;
use Api\Permissions\Requests\CreatePermissionRequest;
use Api\Permissions\Services\PermissionService;
use OpenApi\Attributes as OA;

class PermissionController extends Controller
{
    private $permissionService;

    public function __construct(PermissionService $permissionService)
    {
        $this->permissionService = $permissionService;
    }

    #[OA\Get(
        path: "/permissions",
        tags: ["permissions"],
        summary: "List all permissions",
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

        $data = $this->permissionService->getAll($resourceOptions);
        $parsedData = $this->parseData($data, $resourceOptions);

        return Json::response($parsedData, 200, $data['pagination']);
    }

    #[OA\Get(
        path: "/permissions/{id}",
        tags: ["permissions"],
        summary: "Fetch a permission",
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "integer"),
                description: "Permission ID",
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
                content: new OA\JsonContent(ref: "#/components/schemas/Permission"),
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
            new OA\Response(response: 404, description: "Not found"),
        ],
    )]
    public function getById($permissionId)
    {
        $resourceOptions = $this->parseResourceOptions();

        $data = $this->permissionService->getById($permissionId, $resourceOptions);
        $parsedData = $this->parseData($data, $resourceOptions);

        return Json::response($parsedData);
    }

    #[OA\Post(
        path: "/permissions",
        tags: ["permissions"],
        summary: "Create a new permission",
        requestBody: new OA\RequestBody(
            description: "Permission object",
            content: new OA\JsonContent(ref: "#/components/schemas/Permission"),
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
    public function create(CreatePermissionRequest $request)
    {
        app()['cache']->forget('spatie.permission.cache');
        $data = $request->all();
        return Json::response($this->permissionService->create($data), 201);
    }

    #[OA\Patch(
        path: "/permissions/{id}",
        tags: ["permissions"],
        summary: "Update a permission",
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "integer"),
                description: "Permission ID",
            ),
        ],
        requestBody: new OA\RequestBody(
            description: "Permission object",
            content: new OA\JsonContent(ref: "#/components/schemas/Permission"),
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
    public function update($permissionId, Request $request)
    {
        app()['cache']->forget('spatie.permission.cache');
        $data = $request->all();
        return Json::response($this->permissionService->update($permissionId, $data));
    }

    #[OA\Delete(
        path: "/permissions/{id}",
        tags: ["permissions"],
        summary: "Delete a permission",
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "integer"),
                description: "Permission ID",
            ),
        ],
        security: [
            ["oauth2_security" => []],
        ],
        responses: [
            new OA\Response(
                response: 204,
                description: "Delete a permission",
                content: new OA\JsonContent(ref: "#/components/schemas/Permission"),
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
        ],
    )]
    public function delete($permissionId)
    {
        app()['cache']->forget('spatie.permission.cache');
        return Json::response($this->permissionService->delete($permissionId));
    }
}
