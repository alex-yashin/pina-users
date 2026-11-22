<?php

namespace PinaUsers\Endpoints;

class UserApiKeyEndpoint extends AbstractApiKeyEndpoint
{
    protected function getUserId()
    {
        return $this->attributes()->get('user_id');
    }
}
