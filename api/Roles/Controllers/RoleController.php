<?php

namespace Api\Roles\Controllers;

use Illuminate\Http\Request;
use Infrastructure\Http\Controller;
use Api\Roles\Requests\CreateRoleRequest;
use Api\Roles\Services\RoleService;
use Infrastructure\Transformers\Json;
use Api\Roles\Requests\RolePermissionsRequest;
use OpenApi\Attributes as OA;

class RoleController extends Controller
{
    private $roleService;

    public function __construct(RoleService $roleService)
    {
        $this->roleService = $roleService;
    }

    #[OA\Get(
        path: "/roles",
        tags: ["roles"],
        summary: "List all Roles",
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

        $data = $this->roleService->getAll($resourceOptions);
        $parsedData = $this->parseData($data, $resourceOptions);

        return Json::response($parsedData, 200, $data['pagination']);
    }

    #[OA\Get(
        path: "/roles/{id}",
        tags: ["roles"],
        summary: "Fetch a Role",
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "integer"),
                description: "Role ID",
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
                content: new OA\JsonContent(ref: "#/components/schemas/Role"),
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
            new OA\Response(response: 404, description: "Not found"),
        ],
    )]
    public function getById($roleId)
    {
        $resourceOptions = $this->parseResourceOptions();

        $data = $this->roleService->getById($roleId, $resourceOptions);

        $parsedData = $this->parseData($data, $resourceOptions);

        return Json::response($parsedData);
    }

    #[OA\Post(
        path: "/roles",
        tags: ["roles"],
        summary: "Create a Role",
        requestBody: new OA\RequestBody(
            description: "Role object",
            content: new OA\JsonContent(ref: "#/components/schemas/Role"),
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
    public function create(CreateRoleRequest $request)
    {
        $data = $request->all();

        if (! array_key_exists('guard_name', $data)) {
            $data['guard_name'] = config('auth.defaults.guard');
        }

        return Json::response($this->roleService->create($data), 201);
    }

    #[OA\Patch(
        path: "/roles/{id}",
        tags: ["roles"],
        summary: "Update a Role",
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "integer"),
                description: "Role ID",
            ),
        ],
        requestBody: new OA\RequestBody(
            description: "Role object",
            content: new OA\JsonContent(ref: "#/components/schemas/Role"),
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
    public function update($roleId, Request $request)
    {
        $data = $request->all();

        return Json::response($this->roleService->update($roleId, $data));
    }

    #[OA\Delete(
        path: "/roles/{id}",
        tags: ["roles"],
        summary: "Delete a Role",
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "integer"),
                description: "Role ID",
            ),
        ],
        security: [
            ["oauth2_security" => []],
        ],
        responses: [
            new OA\Response(
                response: 204,
                description: "Delete a role",
                content: new OA\JsonContent(ref: "#/components/schemas/Role"),
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
        ],
    )]
    public function delete($roleId)
    {
        return Json::response($this->roleService->delete($roleId));
    }

    #[OA\Post(
        path: "/roles/{id}/permissions",
        tags: ["roles"],
        summary: "Add Permission(s) to a Role",
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "integer"),
                description: "Role ID",
            ),
        ],
        requestBody: new OA\RequestBody(
            description: "Array of Permission IDs to attach",
            content: new OA\JsonContent(ref: "#/components/schemas/PermissionIdArray"),
        ),
        security: [
            ["oauth2_security" => []],
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Role Permission(s) attached OK",
                content: new OA\JsonContent(ref: "#/components/schemas/Role"),
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
        ],
    )]
    public function addPermissions($roleId, RolePermissionsRequest $request)
    {
        $permissions = $request->all();
        return Json::response($this->roleService->addPermissions($roleId, $permissions));
    }

    #[OA\Delete(
        path: "/roles/{id}/permissions",
        tags: ["roles"],
        summary: "Delete Role's Permission(s)",
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "integer"),
                description: "Role ID",
            ),
        ],
        requestBody: new OA\RequestBody(
            description: "Array of Permission IDs to detach",
            content: new OA\JsonContent(ref: "#/components/schemas/PermissionIdArray"),
        ),
        security: [
            ["oauth2_security" => []],
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Role Permission(s) deleted OK",
                content: new OA\JsonContent(ref: "#/components/schemas/Role"),
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
        ],
    )]
    public function removePermissions($roleId, RolePermissionsRequest $request)
    {
        $permissions = $request->all();
        return Json::response($this->roleService->removePermissions($roleId, $permissions));
    }
}
