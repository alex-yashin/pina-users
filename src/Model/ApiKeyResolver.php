<?php

namespace PinaUsers\Model;

use Exception;
use PinaUsers\SQL\UserApiKeyGateway;

class ApiKeyResolver
{
    /**
     * Resolve an enabled user by a plaintext API key.
     *
     * @return mixed|null
     * @throws Exception
     */
    public function resolveUserId(string $apiKey)
    {
        return UserApiKeyGateway::instance()->findEnabledUserId($apiKey);
    }
}
