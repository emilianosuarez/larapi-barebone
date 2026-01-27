<?php

namespace Infrastructure\Auth\Controllers;

use Infrastructure\Http\Controller;
use Infrastructure\Auth\Requests\ResetPasswordRequest;
use Infrastructure\Auth\Requests\ForgotPasswordRequest;
use Infrastructure\Auth\Services\PasswordResetService;

class PasswordResetController extends Controller
{
    public function __construct(PasswordResetService $passwordResetService)
    {
        $this->passwordResetService = $passwordResetService;
    }

    /**
     * POST /password/forgot
     */
    public function forgot(ForgotPasswordRequest $request)
    {
        return $this->passwordResetService->forgot($request);
    }

    /**
     * POST /password/reset
     */
    public function reset(ResetPasswordRequest $request)
    {
        return $this->passwordResetService->reset($request);
    }
}
