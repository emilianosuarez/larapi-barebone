<?php

namespace Api\Users\Controllers;

use Illuminate\Http\Request;
use Infrastructure\Http\Controller;
use Infrastructure\Transformers\Json;
use Api\Users\Requests\CreateUserRequest;
use Api\Users\Requests\UserRolesRequest;
use Api\Users\Services\UserService;

class UserController extends Controller
{
    private $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    /**
    * @OA\Get(
        *   path="/users",
        *   tags={"users"},
        *   summary="List all users",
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
        * ),
        *
        * List all Users.
        *
        * @return \Illuminate\Http\Response
    */
    public function getAll()
    {
        $resourceOptions = $this->parseResourceOptions();

        $data = $this->userService->getAll($resourceOptions);
        $parsedData = $this->parseData($data, $resourceOptions);

        return Json::response($parsedData, 200, $data['pagination']);
    }

    /**
    * @OA\Get(
    *     path="/users/{id}",
    *     tags={"users"},
    *     summary="Fetch user",
    *     @OA\Parameter(
    *          name="id",
    *          in="path",
    *          required=true,
    *          @OA\Schema(type="integer"),
    *          description="UI",
    *      ),
    *     @OA\Parameter(
    *          name="filters",
    *          in="query",
    *          @OA\Schema(type="string"),
    *     ),
    *     @OA\Response(
    *          response=200,
    *          description="OK",
    *          @OA\JsonContent(ref="#/components/schemas/User")
    *      ),
    *      security={
    *          {"oauth2_security": {}},
    *      },
    * ),
    */
    public function getById($userId)
    {
        $resourceOptions = $this->parseResourceOptions();

        $data = $this->userService->getById($userId, $resourceOptions);
        $parsedData = $this->parseData($data, $resourceOptions);

        return Json::response($parsedData);
    }

    /**
    * @OA\Post(
    *     path="/users",
    *     tags={"users"},
    *     summary="Create new user",
    *     @OA\RequestBody(
    *          @OA\JsonContent(ref="#/components/schemas/User"),
    *          description="User object"
    *     ),
    *     @OA\Response(response=201, description="Created"),
    *     @OA\Response(response=401, description="Unauthorized"),
    *     @OA\Response(response=422, description="Data validation error")
    * ),
    */
    public function create(CreateUserRequest $request)
    {   
        $data = $request->all();
        return Json::response($this->userService->create($data), 201);
    }

    /**
    * @OA\Patch(
    *     path="/users/{id}",
    *     tags={"users"},
    *     summary="Update user",
    *     @OA\Parameter(
    *         name="id",
    *         in="path",
    *         required=true,
    *         @OA\Schema(type="integer"),
    *         description="User ID",
    *     ),
    *     @OA\RequestBody(
    *         @OA\JsonContent(ref="#/components/schemas/UserUpdate"),
    *         description="User object"
    *     ),
    *     security={
    *         {"oauth2_security": {}},
    *     },
    *     @OA\Response(response=204, description="Updated"),
    *     @OA\Response(response=401, description="Unauthorized"),
    *     @OA\Response(response=422, description="Data validation error")
    * ),
    */
    public function update($userId, Request $request)
    {
        $data = $request->except(['email']);
        return Json::response($this->userService->update($userId, $data));
    }

    public function delete($userId)
    {
        return Json::response($this->userService->delete($userId));
    }

    /**
    * @OA\Post(
    *     path="/users/{id}/roles",
    *     tags={"users"},
    *     summary="Add Role(s) to a User",
    *     @OA\Parameter(
    *          name="id",
    *          in="path",
    *          required=true,
    *          @OA\Schema(type="integer"),
    *          description="UUID",
    *      ),
    *      @OA\RequestBody(
    *          @OA\JsonContent(ref="#/components/schemas/UserIdsArray"),
    *          description="Role ID",
    *     ),
    *      @OA\Response(
    *          response=200,
    *          description="User Role(s) attached OK",
    *          @OA\JsonContent(ref="#/components/schemas/User")
    *      ),
    *      security={
    *          {"oauth2_security": {}},
    *      },
    * ),
    */
    public function addRoles($userId, UserRolesRequest $request)
    {
        $roles = $request->all();
        return Json::response($this->userService->addRoles($userId, $roles));
    }

    /**
    * @OA\Patch(
    *     path="/users/{id}/roles",
    *     tags={"users"},
    *     summary="Update User's Role(s)",
    *     @OA\Parameter(
    *          name="id",
    *          in="path",
    *          required=true,
    *          @OA\Schema(type="integer"),
    *          description="User ID",
    *     ),
    *      @OA\RequestBody(
    *          @OA\JsonContent(ref="#/components/schemas/UserIdsArray"),
    *          description="Role ID",
    *     ),
    *      @OA\Response(
    *          response=200,
    *          description="User Role(s) updated OK",
    *          @OA\JsonContent(ref="#/components/schemas/User")
    *      ),
    *      security={
    *          {"oauth2_security": {}},
    *      },
    * ),
    */
    public function setRoles($userId, UserRolesRequest $request)
    {
        $roles = $request->all();
        return Json::response($this->userService->setRoles($userId, $roles));
    }

    /**
    * @OA\Delete(
    *     path="/users/{id}/roles",
    *     tags={"users"},
    *     summary="Delete User's Role(s)",
    *     @OA\Parameter(
    *          name="id",
    *          in="path",
    *          required=true,
    *          @OA\Schema(type="integer"),
    *          description="User ID",
    *     ),
    *      @OA\RequestBody(
    *          @OA\JsonContent(ref="#/components/schemas/UserIdsArray"),
    *          description="Role ID",
    *     ),
    *      @OA\Response(
    *          response=200,
    *          description="User Role(s) deleted OK",
    *          @OA\JsonContent(ref="#/components/schemas/User")
    *      ),
    *      security={
    *          {"oauth2_security": {}},
    *      },
    * ),
    */
    public function removeRoles($userId, UserRolesRequest $request)
    {
        $roles = $request->all();
        return Json::response($this->userService->removeRoles($userId, $roles));
    }
}
