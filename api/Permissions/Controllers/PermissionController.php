<?php

namespace Api\Permissions\Controllers;

use Illuminate\Http\Request;
use Infrastructure\Http\Controller;
use Infrastructure\Transformers\Json;
use Api\Permissions\Requests\CreatePermissionRequest;
use Api\Permissions\Services\PermissionService;

class PermissionController extends Controller
{
    private $permissionService;

    public function __construct(PermissionService $permissionService)
    {
        $this->permissionService = $permissionService;
    }

    /**
     *  @OA\Get(
     *      path="/permissions",
     *      tags={"permissions"},
     *      summary="List all permissions",
     *      @OA\Parameter(
     *          name="filters",
     *          in="query",
     *          @OA\Schema(type="string"),
     *      ),
     *      security={
     *          {"oauth2_security": {}},
     *      },
     *      @OA\Response(response=200, description="OK"),
     *      @OA\Response(response=401, description="Unauthorized"),
     *  )
     */
    public function getAll()
    {
        $resourceOptions = $this->parseResourceOptions();

        $data = $this->permissionService->getAll($resourceOptions);
        $parsedData = $this->parseData($data, $resourceOptions);

        return Json::response($parsedData, 200, $data['pagination']);
    }

    /**
     *  @OA\Get(
     *      path="/permissions/{id}",
     *      tags={"permissions"},
     *      summary="Fetch a permission",
     *      @OA\Parameter(
     *          name="id",
     *          in="path",
     *          required=true,
     *          @OA\Schema(type="integer"),
     *          description="Permission ID",
     *      ),
     *      @OA\Parameter(
     *          name="filters",
     *          in="query",
     *          @OA\Schema(type="string"),
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="OK",
     *          @OA\JsonContent(ref="#/components/schemas/Permission")
     *      ),
     *      @OA\Response(response=401, description="Unauthorized"),
     *      @OA\Response(response=404, description="Not found"),
     *      security={
     *          {"oauth2_security": {}},
     *      },
     *  ),
     */
    public function getById($permissionId)
    {
        $resourceOptions = $this->parseResourceOptions();

        $data = $this->permissionService->getById($permissionId, $resourceOptions);
        $parsedData = $this->parseData($data, $resourceOptions);

        return Json::response($parsedData);
    }

    /**
     *  @OA\Post(
     *      path="/permissions",
     *      tags={"permissions"},
     *      summary="Create a new permission",
     *      @OA\RequestBody(
     *          @OA\JsonContent(ref="#/components/schemas/Permission"),
     *          description="Permission object"
     *      ),
     *      @OA\Response(response=201, description="Created"),
     *      @OA\Response(response=401, description="Unauthorized"),
     *      @OA\Response(response=422, description="Data validation error"),
     *      security={
     *          {"oauth2_security": {}},
     *      },
     *  ),
     */
    public function create(CreatePermissionRequest $request)
    {
        app()['cache']->forget('spatie.permission.cache');
        $data = $request->all();
        return Json::response($this->permissionService->create($data), 201);
    }

    /**
     *  @OA\Patch(
     *      path="/permissions/{id}",
     *      tags={"permissions"},
     *      summary="Update a permission",
     *      @OA\Parameter(
     *          name="id",
     *          in="path",
     *          required=true,
     *          @OA\Schema(type="integer"),
     *          description="Permission ID",
     *      ),
     *      @OA\RequestBody(
     *          @OA\JsonContent(ref="#/components/schemas/Permission"),
     *          description="Permission object"
     *      ),
     *      security={
     *          {"oauth2_security": {}},
     *      },
     *      @OA\Response(response=204, description="Updated"),
     *      @OA\Response(response=401, description="Unauthorized"),
     *      @OA\Response(response=422, description="Data validation error")
     *  ),
     */
    public function update($permissionId, Request $request)
    {
        app()['cache']->forget('spatie.permission.cache');
        $data = $request->all();
        return Json::response($this->permissionService->update($permissionId, $data));
    }

    /**
     *  @OA\Delete(
     *      path="/permissions/{id}",
     *      tags={"permissions"},
     *      summary="Delete a permission",
     *      @OA\Parameter(
     *          name="id",
     *          in="path",
     *          required=true,
     *          @OA\Schema(type="integer"),
     *          description="Permission ID",
     *      ),
     *      @OA\Response(
     *          response=204,
     *          description="Delete a permission",
     *          @OA\JsonContent(ref="#/components/schemas/Permission")
     *      ),
     *      security={
     *          {"oauth2_security": {}},
     *      },
     *  ),
     */
    public function delete($permissionId)
    {
        app()['cache']->forget('spatie.permission.cache');
        return Json::response($this->permissionService->delete($permissionId));
    }
}
