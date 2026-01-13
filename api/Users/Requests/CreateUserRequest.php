<?php

namespace Api\Users\Requests;

use Infrastructure\Http\ApiRequest;

class CreateUserRequest extends ApiRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        $passwordRule = 'required|string|min:' . config('auth.password_length_min');

        return [
            'email' => 'required|email',
            'name' => 'required|string',
            'password' => $passwordRule,
        ];
    }

    public function attributes()
    {
        return [
        ];
    }
}
