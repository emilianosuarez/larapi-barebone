<?php

namespace Infrastructure\Auth\Controllers;

use Infrastructure\Http\Controller;
use Infrastructure\Auth\Requests\ResetPasswordRequest;
use Infrastructure\Auth\Requests\ForgotPasswordRequest;
use Infrastructure\Auth\Services\PasswordResetService;
use OpenApi\Attributes as OA;

class PasswordResetController extends Controller
{
    public function __construct(PasswordResetService $passwordResetService)
    {
        $this->passwordResetService = $passwordResetService;
    }

    #[OA\Post(
        path: "/password/forgot",
        tags: ["auth"],
        summary: "Request a password reset notification",
        requestBody: new OA\RequestBody(
            description: "Identifier of the account to reset, and the channel to notify",
            content: new OA\JsonContent(
                required: ["identifier"],
                properties: [
                    new OA\Property(property: "identifier", type: "string", example: "john@mail.com"),
                    new OA\Property(property: "channel", type: "string", enum: ["email", "sms", "whatsapp"]),
                ],
            ),
        ),
        responses: [
            new OA\Response(response: 200, description: "OK"),
            new OA\Response(response: 422, description: "Data validation error"),
        ],
    )]
    public function forgot(ForgotPasswordRequest $request)
    {
        return $this->passwordResetService->forgot($request);
    }

    #[OA\Post(
        path: "/password/reset",
        tags: ["auth"],
        summary: "Reset a password using a previously issued reset token",
        requestBody: new OA\RequestBody(
            description: "Reset token and new password",
            content: new OA\JsonContent(
                required: ["user_id", "token", "password", "password_confirmation"],
                properties: [
                    new OA\Property(property: "user_id", type: "integer"),
                    new OA\Property(property: "token", type: "string"),
                    new OA\Property(property: "password", type: "string", example: "12345678"),
                    new OA\Property(property: "password_confirmation", type: "string", example: "12345678"),
                ],
            ),
        ),
        responses: [
            new OA\Response(response: 200, description: "OK"),
            new OA\Response(response: 422, description: "Data validation error"),
        ],
    )]
    public function reset(ResetPasswordRequest $request)
    {
        return $this->passwordResetService->reset($request);
    }
}
