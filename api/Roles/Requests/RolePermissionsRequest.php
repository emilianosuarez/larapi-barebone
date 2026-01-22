<?php

namespace Api\Roles\Requests;

use Infrastructure\Http\ApiRequest;

class RolePermissionsRequest extends ApiRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
        ];
    }
}
