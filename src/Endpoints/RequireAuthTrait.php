<?php

namespace PinaUsers\Endpoints;

use Pina\App;
use Pina\ForbiddenException;
use PinaUsers\Auth;

trait RequireAuthTrait
{
    protected function getAuth(): Auth
    {
        return App::load(Auth::class);
    }

    /**
     * @return mixed идентификатор текущего пользователя
     * @throws ForbiddenException если пользователь не авторизован
     */
    protected function requireUserId()
    {
        $userId = $this->getAuth()->userId();
        if (empty($userId)) {
            throw new ForbiddenException();
        }

        return $userId;
    }
}
