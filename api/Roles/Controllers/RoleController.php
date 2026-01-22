<?php

namespace Api\Roles\Controllers;

use Illuminate\Http\Request;
use Infrastructure\Http\Controller;
use Api\Roles\Requests\CreateRoleRequest;
use Api\Roles\Services\RoleService;
use Infrastructure\Transformers\Json;
use Api\Roles\Requests\RolePermissionsRequest;

class RoleController extends Controller
{
    private $roleService;

    public function __construct(RoleService $roleService)
    {
        $this->roleService = $roleService;
    }

    /**
     * @OA\Get(
     *   path="/roles",
     *   tags={"roles"},
     *   summary="List all Roles",
     *   @OA\Parameter(
     *      name="filters",
     *      in="query",
     *      @OA\Schema(type="string"),
     *   ),
     *   security={
     *      {"oauth2_security": {}},
     *   },
     *   @OA\Response(response=200, description="OK"),
     *   @OA\Response(response=401, description="Unauthorized"),
     * )
     *
     * List all Roles.
     *
     * @return \Illuminate\Http\Response
    */
    public function getAll()
    {
        $resourceOptions = $this->parseResourceOptions();

        $data = $this->roleService->getAll($resourceOptions);
        $parsedData = $this->parseData($data, $resourceOptions);

        return Json::response($parsedData, 200, $data['pagination']);
    }

    /**
     * @OA\Get(
     *     path="/roles/{id}",
     *     tags={"roles"},
     *     summary="Fetch a Role",
     *     @OA\Parameter(
     *          name="id",
     *          in="path",
     *          required=true,
     *          @OA\Schema(type="integer"),
     *          description="UI",
     *      ),
     *    @OA\Parameter(
     *          name="filters",
     *          in="query",
     *          @OA\Schema(type="string"),
     *    ),
     *     @OA\Response(
     *          response=200,
     *          description="OK",
     *          @OA\JsonContent(ref="#/components/schemas/Role")
     *      ),
     *     @OA\Response(response=404, description="Not found"),
     *   security={
     *      {"oauth2_security": {}},
     *   },
     * ),
     */
    public function getById($roleId)
    {
        $resourceOptions = $this->parseResourceOptions();

        $data = $this->roleService->getById($roleId, $resourceOptions);

        $parsedData = $this->parseData($data, $resourceOptions);

        return Json::response($parsedData);
    }

    /**
     * @OA\Post(
     *   path="/roles",
     *   tags={"roles"},
     *   summary="Create a Role",
     *   @OA\RequestBody(
     *          @OA\JsonContent(ref="#/components/schemas/Role"),
     *          description="Role object"
     *   ),
     *   security={
     *      {"oauth2_security": {}},
     *   },
     *   @OA\Response(response=201, description="Created"),
     *   @OA\Response(response=401, description="Unauthorized"),
     *   @OA\Response(response=422, description="Data validation error")
     * )
     *
     * Create a Role.
     *
     * @return \Illuminate\Http\Response
    */
    public function create(CreateRoleRequest $request)
    {
        $data = $request->all();

        if (! array_key_exists('guard_name', $data)) {
            $data['guard_name'] = config('auth.defaults.guard');
        }

        return Json::response($this->roleService->create($data), 201);
    }

    /**
     * @OA\Patch(
     *     path="/roles/{id}",
     *     tags={"roles"},
     *     summary="Update a Role",
     *     @OA\Parameter(
     *          name="id",
     *          in="path",
     *          required=true,
     *          @OA\Schema(type="integer"),
     *          description="Role ID",
     *      ),
     *      @OA\RequestBody(
     *          @OA\JsonContent(ref="#/components/schemas/Role"),
     *          description="Role object"
     *      ),
     *   security={
     *      {"oauth2_security": {}},
     *   },
     *   @OA\Response(response=204, description="Updated"),
     *   @OA\Response(response=401, description="Unauthorized"),
     *   @OA\Response(response=422, description="Data validation error")
     * ),
     */
    public function update($roleId, Request $request)
    {
        $data = $request->all();

        return Json::response($this->roleService->update($roleId, $data));
    }

    /**
     * @OA\Delete(
     *     path="/roles/{id}",
     *     tags={"roles"},
     *     summary="Delete a Role",
     *     @OA\Parameter(
     *          name="id",
     *          in="path",
     *          required=true,
     *          @OA\Schema(type="integer"),
     *          description="UI",
     *      ),
     *     @OA\Response(
     *          response=204,
     *          description="Delete a role",
     *          @OA\JsonContent(ref="#/components/schemas/Role")
     *      ),
     *   security={
     *      {"oauth2_security": {}},
     *   },
     * ),
     */
    public function delete($roleId)
    {
        return Json::response($this->roleService->delete($roleId));
    }

    /**
     * @OA\Post(
     *     path="/roles/{id}/permissions",
     *     tags={"roles"},
     *     summary="Add Permission(s) to a Role",
     *     @OA\Parameter(
     *          name="id",
     *          in="path",
     *          required=true,
     *          @OA\Schema(type="integer"),
     *          description="UUID",
     *      ),
     *      @OA\RequestBody(
     *          @OA\JsonContent(ref="#/components/schemas/ExampleArray"),
     *          description="Permission ID",
     *     ),
     *      @OA\Response(
     *          response=200,
     *          description="Role Permission(s) attached OK",
     *          @OA\JsonContent(ref="#/components/schemas/Role")
     *      ),
     *      security={
     *          {"oauth2_security": {}},
     *      },
     * ),
     */
    public function addPermissions($roleId, RolePermissionsRequest $request)
    {
        $permissions = $request->all();
        return Json::response($this->roleService->addPermissions($roleId, $permissions));
    }

    /**
     * @OA\Delete(
     *     path="/roles/{id}/permissions",
     *     tags={"roles"},
     *     summary="Delete Role's Permission(s)",
     *     @OA\Parameter(
     *          name="id",
     *          in="path",
     *          required=true,
     *          @OA\Schema(type="integer"),
     *          description="UUID",
     *      ),
     *      @OA\RequestBody(
     *          @OA\JsonContent(ref="#/components/schemas/ExampleArray"),
     *          description="Permission ID",
     *     ),
     *      @OA\Response(
     *          response=200,
     *          description="Role Permission(s) deleted OK",
     *          @OA\JsonContent(ref="#/components/schemas/Role")
     *      ),
     *      security={
     *          {"oauth2_security": {}},
     *      },
     * ),
     */
    public function removePermissions($roleId, RolePermissionsRequest $request)
    {
        $permissions = $request->all();
        return Json::response($this->roleService->removePermissions($roleId, $permissions));
    }
}
