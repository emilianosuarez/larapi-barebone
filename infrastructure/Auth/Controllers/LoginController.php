<?php

namespace Infrastructure\Auth\Controllers;

use Illuminate\Http\Request;
use Infrastructure\Auth\LoginProxy;
use Infrastructure\Auth\Requests\LoginRequest;
use Infrastructure\Http\Controller;
use OpenApi\Attributes as OA;

class LoginController extends Controller
{
    private $loginProxy;

    public function __construct(LoginProxy $loginProxy)
    {
        $this->loginProxy = $loginProxy;
    }

    #[OA\Post(
        path: "/login",
        tags: ["auth"],
        summary: "Exchange credentials for an access token",
        requestBody: new OA\RequestBody(
            description: "User credentials",
            content: new OA\JsonContent(
                required: ["email", "password"],
                properties: [
                    new OA\Property(property: "email", type: "string", example: "john@mail.com"),
                    new OA\Property(property: "password", type: "string", example: "12345678"),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "OK",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "token_type", type: "string", example: "Bearer"),
                        new OA\Property(property: "access_token", type: "string"),
                        new OA\Property(property: "refresh_token", type: "string"),
                        new OA\Property(property: "expires_in", type: "integer"),
                        new OA\Property(property: "ecosystem_id", type: "integer"),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: "Invalid credentials"),
            new OA\Response(response: 422, description: "Data validation error"),
        ],
    )]
    public function login(LoginRequest $request)
    {
        $email = $request->get('email');
        $password = $request->get('password');

        return $this->response($this->loginProxy->attemptLogin($email, $password));
    }

    #[OA\Post(
        path: "/login/refresh",
        tags: ["auth"],
        summary: "Exchange a refresh token cookie for a new access token",
        responses: [
            new OA\Response(
                response: 200,
                description: "OK",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "token_type", type: "string", example: "Bearer"),
                        new OA\Property(property: "access_token", type: "string"),
                        new OA\Property(property: "refresh_token", type: "string"),
                        new OA\Property(property: "expires_in", type: "integer"),
                        new OA\Property(property: "ecosystem_id", type: "integer"),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: "Invalid or missing refresh token"),
        ],
    )]
    public function refresh(Request $request)
    {
        return $this->response($this->loginProxy->attemptRefresh());
    }

    #[OA\Post(
        path: "/logout",
        tags: ["auth"],
        summary: "Revoke the current access and refresh tokens",
        security: [
            ["oauth2_security" => []],
        ],
        responses: [
            new OA\Response(response: 204, description: "Logged out"),
            new OA\Response(response: 401, description: "Unauthorized"),
        ],
    )]
    public function logout()
    {
        $this->loginProxy->logout();

        return $this->response(null, 204);
    }
}
