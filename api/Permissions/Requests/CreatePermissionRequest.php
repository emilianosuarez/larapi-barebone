<?php

namespace Api\Permissions\Requests;

use Infrastructure\Http\ApiRequest;

class CreatePermissionRequest extends ApiRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'name' => 'required|string',
            'guard_name' => 'required|string',
        ];
    }

    public function attributes()
    {
        return [

        ];
    }
}
