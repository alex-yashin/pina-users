<?php

namespace PinaUsers\Endpoints;

use Pina\App;
use PinaUsers\Auth;

class MyApiKeyEndpoint extends AbstractApiKeyEndpoint
{
    protected function getUserId()
    {
        /** @var Auth $auth */
        $auth = App::load(Auth::class);

        return $auth->userId();
    }
}
