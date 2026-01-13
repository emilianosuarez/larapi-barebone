<?php

namespace Api\Ecosystems\Requests;

use Infrastructure\Http\ApiRequest;

class CreateEcosystemRequest extends ApiRequest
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

    public function attributes()
    {
        return [

        ];
    }
}
