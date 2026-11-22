<?php

namespace PinaUsers\SQL;

use Exception;
use Pina\Data\Schema;
use Pina\TableDataGateway;
use Pina\Types\TokenType;
use PinaUsers\Types\UserType;

class UserApiKeyGateway extends TableDataGateway
{
    public function getTable(): string
    {
        return 'user_api_key';
    }

    /**
     * @throws Exception
     */
    public function getSchema(): Schema
    {
        $schema = parent::getSchema();
        $schema->add('user_id', 'Пользователь', UserType::class)->setStatic();
        $schema->setPrimaryKey(['user_id']);
        $schema->add('api_key', 'API KEY', TokenType::class)->setStatic();
        $schema->addUniqueKey(['api_key']);
        $schema->addCreatedAt('Создано');

        return $schema;
    }

    /**
     * Resolve an enabled user by the plaintext API key.
     *
     * @return mixed|null
     * @throws Exception
     */
    public function findEnabledUserId(string $apiKey)
    {
        if ('' === $apiKey) {
            return null;
        }

        $userId = $this->whereBy('api_key', $apiKey)->value('user_id');
        if (empty($userId)) {
            return null;
        }

        return UserGateway::instance()
            ->whereId($userId)
            ->whereBy('enabled', 'Y')
            ->value('id');
    }

    /**
     * Generate and replace the key belonging to a user.
     *
     * @return string
     * @throws Exception
     */
    public function replaceForUser($userId): string
    {
        $apiKey = $this->generateApiKey();

        $this->whereBy('user_id', $userId)->delete();
        $this->insert([
            'user_id' => $userId,
            'api_key' => $apiKey,
        ]);

        return $apiKey;
    }

    public function generateApiKey(): string
    {
        $characters = 'ABCDEFGHIJKLMNOPRQSTUVWXYZ0123456789';
        $lastIndex = strlen($characters) - 1;
        $apiKey = '';

        for ($index = 0; $index < 32; $index++) {
            $apiKey .= $characters[random_int(0, $lastIndex)];
        }

        return $apiKey;
    }
}
