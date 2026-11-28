<?php

namespace PinaUsers\Model;

use PinaUsers\SQL\UserGateway;

/**
 * Находит пользователя по email, а если такого нет - служебного пользователя интеграции
 * ("<Имя> Bot" без email, отключенный), создавая его при необходимости
 */
class BotUserResolver
{
    private const BOT_LAST_NAME = 'Bot';

    /** @var string */
    protected $botName;

    public function __construct(string $botName)
    {
        $this->botName = $botName;
    }

    public function resolveUserId(?string $email)
    {
        if (!empty($email)) {
            $id = UserGateway::instance()->whereBy('email', $email)->value('id');
            if (!empty($id)) {
                return $id;
            }
        }

        return $this->resolveBotUserId();
    }

    public function resolveBotUserId()
    {
        $id = UserGateway::instance()
            ->whereNull('email')
            ->whereBy('first_name', $this->botName)
            ->whereBy('last_name', self::BOT_LAST_NAME)
            ->value('id');

        if (!empty($id)) {
            return $id;
        }

        return UserGateway::instance()->insertGetId([
            'first_name' => $this->botName,
            'last_name' => self::BOT_LAST_NAME,
            'enabled' => 'N',
        ]);
    }
}
