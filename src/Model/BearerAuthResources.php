<?php

namespace PinaUsers\Model;

use Pina\Container\SingletonTrait;

/**
 * Ресурсы, на которых пользователь определяется только по API-ключу из заголовка
 * Authorization: Bearer; cookie-сессия там игнорируется, что исключает CSRF через браузер
 */
class BearerAuthResources
{
    use SingletonTrait;

    protected $resources = [];

    public function add(string $resource)
    {
        $this->resources[] = trim($resource, '/');
    }

    public function has(string $resource): bool
    {
        return in_array(trim($resource, '/'), $this->resources, true);
    }
}
