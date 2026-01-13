<?php

namespace Api\Users\Controllers;

use Illuminate\Http\Request;
use Infrastructure\Http\Controller;
use Infrastructure\Transformers\Json;
use Api\Users\Requests\CreateUserRequest;
use Api\Users\Services\UserService;

class UserController extends Controller
{
    private $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    public function getAll()
    {
        $resourceOptions = $this->parseResourceOptions();

        $data = $this->userService->getAll($resourceOptions);
        $parsedData = $this->parseData($data, $resourceOptions);

        return Json::response($parsedData, 200, $data['pagination']);
    }

    public function getById($userId)
    {
        $resourceOptions = $this->parseResourceOptions();

        $data = $this->userService->getById($userId, $resourceOptions);
        $parsedData = $this->parseData($data, $resourceOptions);

        return Json::response($parsedData);
    }

    public function create(CreateUserRequest $request)
    {   
        $data = $request->all();
        return Json::response($this->userService->create($data), 201);
    }

    public function update($userId, Request $request)
    {
        $data = $request->except(['email']);
        return Json::response($this->userService->update($userId, $data));
    }

    public function delete($userId)
    {
        return Json::response($this->userService->delete($userId));
    }
}
