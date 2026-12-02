<?php

namespace App\Http\Controllers\Integration\V1;

use App\Http\Controllers\Controller as BaseController;
use App\Models\Client;
use App\Models\Integration;
use Illuminate\Http\Request;

abstract class Controller extends BaseController
{
    use Responds;

    protected function integration(Request $request): Integration
    {
        return $request->attributes->get('integration');
    }

    protected function client(Request $request): Client
    {
        return $request->attributes->get('integration_client');
    }
}
