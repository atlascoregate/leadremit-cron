<?php

namespace App\Http\Requests\Api;

use App\Enum\Chanel;
use App\Enum\Services;
use Illuminate\Validation\Rule;
use App\Http\Requests\Api\ApiRequest;


class SwitchRequest extends ApiRequest
{

    public function rules()
    {
        return [
            'chanel' => 'required|' . Rule::in(Chanel::$chanels),
            'service' => 'required|' . Rule::in(Services::$services),
        ];
    }
}
