<?php

namespace Infrastructure\Auth\Services;

use Infrastructure\Auth\Factories\PasswordResetChannelFactory;
use Api\Users\Repositories\UserRepository;
use Api\Users\Exceptions\UserNotFoundException;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Hash;
use Infrastructure\Transformers\Json;

class PasswordResetService
{
    const STATUS_OK = 'OK';

    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    public function forgot($request)
    {
        $identifier = $request->input('identifier');
        $channel = $request->input('channel', 'email');

        $user = $this->userRepository->getByEmail($identifier);
        if (!$user) {
            throw new UserNotFoundException();
        }

        $token = Password::broker()->createToken($user);
        
        $resetChannel = PasswordResetChannelFactory::make($channel);
        $resetChannel->send($user, $token);

        $result = [
            'identifier' => $identifier,
            'status' => self::STATUS_OK,
        ];
        return Json::response($result);
    }

    public function reset($request)
    {
        $user = $this->userRepository->getById($request->user_id);
        if (!$user) {
            throw new UserNotFoundException();
        }

        $resetData = [
            'email' => $user->email,
            'password' => $request->password,
            'password_confirmation' => $request->password_confirmation,
            'token' => $request->token,
        ];

        $status = Password::broker()->reset($resetData,
            function ($user, $password) {
                $user->password = Hash::make($password);
                $user->save();
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json([
                'message' => __('Invalid or expired token'),
            ], 422);
        }

        return Json::response([
            'status' => 'password_reset'
        ]);
    }
}