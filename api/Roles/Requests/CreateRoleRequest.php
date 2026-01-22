<?php

namespace Api\Roles\Requests;

use Infrastructure\Http\ApiRequest;

class CreateRoleRequest extends ApiRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'name' => 'required|string'
        ];
    }
    public function attributes()
    {
        return [
            'name' => 'the role\'s name'
        ];
    }
}
