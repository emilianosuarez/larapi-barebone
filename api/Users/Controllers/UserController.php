<?php

namespace Api\Users\Controllers;

use Illuminate\Http\Request;
use Infrastructure\Http\Controller;
use Infrastructure\Transformers\Json;
use Api\Users\Requests\CreateUserRequest;
use Api\Users\Requests\UserRolesRequest;
use Api\Users\Services\UserService;
use OpenApi\Attributes as OA;

class UserController extends Controller
{
    private $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    #[OA\Get(
        path: "/users",
        tags: ["users"],
        summary: "List all users",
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

        $data = $this->userService->getAll($resourceOptions);
        $parsedData = $this->parseData($data, $resourceOptions);

        return Json::response($parsedData, 200, $data['pagination']);
    }

    #[OA\Get(
        path: "/users/{id}",
        tags: ["users"],
        summary: "Fetch user",
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "integer"),
                description: "User ID",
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
                content: new OA\JsonContent(ref: "#/components/schemas/User"),
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
            new OA\Response(response: 404, description: "Not found"),
        ],
    )]
    public function getById($userId)
    {
        $resourceOptions = $this->parseResourceOptions();

        $data = $this->userService->getById($userId, $resourceOptions);
        $parsedData = $this->parseData($data, $resourceOptions);

        return Json::response($parsedData);
    }

    #[OA\Post(
        path: "/users",
        tags: ["users"],
        summary: "Create new user",
        requestBody: new OA\RequestBody(
            description: "User object",
            content: new OA\JsonContent(ref: "#/components/schemas/User"),
        ),
        responses: [
            new OA\Response(response: 201, description: "Created"),
            new OA\Response(response: 422, description: "Data validation error"),
        ],
    )]
    public function create(CreateUserRequest $request)
    {
        $data = $request->all();
        return Json::response($this->userService->create($data), 201);
    }

    #[OA\Patch(
        path: "/users/{id}",
        tags: ["users"],
        summary: "Update user",
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "integer"),
                description: "User ID",
            ),
        ],
        requestBody: new OA\RequestBody(
            description: "User object",
            content: new OA\JsonContent(ref: "#/components/schemas/UserUpdate"),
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
    public function update($userId, Request $request)
    {
        $data = $request->except(['email']);
        return Json::response($this->userService->update($userId, $data));
    }

    #[OA\Delete(
        path: "/users/{id}",
        tags: ["users"],
        summary: "Delete a user",
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "integer"),
                description: "User ID",
            ),
        ],
        security: [
            ["oauth2_security" => []],
        ],
        responses: [
            new OA\Response(
                response: 204,
                description: "Delete a user",
                content: new OA\JsonContent(ref: "#/components/schemas/User"),
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
        ],
    )]
    public function delete($userId)
    {
        return Json::response($this->userService->delete($userId));
    }

    #[OA\Post(
        path: "/users/{id}/roles",
        tags: ["users"],
        summary: "Add Role(s) to a User",
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "integer"),
                description: "User ID",
            ),
        ],
        requestBody: new OA\RequestBody(
            description: "Array of Role IDs to attach",
            content: new OA\JsonContent(ref: "#/components/schemas/RoleIdArray"),
        ),
        security: [
            ["oauth2_security" => []],
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "User Role(s) attached OK",
                content: new OA\JsonContent(ref: "#/components/schemas/User"),
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
        ],
    )]
    public function addRoles($userId, UserRolesRequest $request)
    {
        $roles = $request->all();
        return Json::response($this->userService->addRoles($userId, $roles));
    }

    #[OA\Patch(
        path: "/users/{id}/roles",
        tags: ["users"],
        summary: "Update User's Role(s)",
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "integer"),
                description: "User ID",
            ),
        ],
        requestBody: new OA\RequestBody(
            description: "Array of Role IDs to set",
            content: new OA\JsonContent(ref: "#/components/schemas/RoleIdArray"),
        ),
        security: [
            ["oauth2_security" => []],
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "User Role(s) updated OK",
                content: new OA\JsonContent(ref: "#/components/schemas/User"),
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
        ],
    )]
    public function setRoles($userId, UserRolesRequest $request)
    {
        $roles = $request->all();
        return Json::response($this->userService->setRoles($userId, $roles));
    }

    #[OA\Delete(
        path: "/users/{id}/roles",
        tags: ["users"],
        summary: "Delete User's Role(s)",
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "integer"),
                description: "User ID",
            ),
        ],
        requestBody: new OA\RequestBody(
            description: "Array of Role IDs to detach",
            content: new OA\JsonContent(ref: "#/components/schemas/RoleIdArray"),
        ),
        security: [
            ["oauth2_security" => []],
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "User Role(s) deleted OK",
                content: new OA\JsonContent(ref: "#/components/schemas/User"),
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
        ],
    )]
    public function removeRoles($userId, UserRolesRequest $request)
    {
        $roles = $request->all();
        return Json::response($this->userService->removeRoles($userId, $roles));
    }
}
