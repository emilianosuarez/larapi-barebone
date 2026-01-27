<?php

namespace Infrastructure\Auth\Requests;

use Infrastructure\Http\ApiRequest;

class ForgotPasswordRequest extends ApiRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'identifier' => 'required|string',
            'channel' => 'nullable|string|in:email,sms,whatsapp',
        ];
    }
}
