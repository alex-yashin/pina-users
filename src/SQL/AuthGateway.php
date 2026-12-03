<?php

namespace PinaUsers\SQL;

use Exception;
use Pina\Types\UnsignedIntegerType;
use Pina\Data\Schema;
use Pina\TableDataGateway;
use Pina\Types\IntegerType;
use Pina\Types\StringType;
use Pina\Types\TokenType;

use PinaUsers\Auth;

use function Pina\__;

/**
 * Авторизационные сессии.
 *
 * Актуальность сессии считается от created_at, а не по заранее рассчитанной дате устаревания:
 * срок жизни задается методами resolveExpirationInterval()/resolveMaxExpirationInterval()
 * и может зависеть от пользователя и меняться в любой момент, сразу действуя на живые сессии
 */
class AuthGateway extends TableDataGateway
{
    public function getTable(): string
    {
        return 'auth';
    }

    /**
     * @throws Exception
     */
    public function getSchema(): Schema
    {
        $schema = parent::getSchema();
        $schema->add('id', 'ID', TokenType::class);
        $schema->setPrimaryKey(['id']);
        $schema->add('user_id', __('Пользователь'), IntegerType::class);
        $schema->add('user_agent', __('User Agent'), StringType::class);
        $schema->add('ip', 'IP', UnsignedIntegerType::class);
        $schema->addCreatedAt();
        return $schema;
    }

    public function getTriggers()
    {
        $userTable = UserGateway::instance()->getTable();
        return array_merge(parent::getTriggers(), [
            [
                $this->getTable(),
                'after insert',
                "UPDATE $userTable SET last_login_at=NOW() WHERE id=NEW.user_id"
            ],
        ]);
    }

    /**
     * Срок жизни сессии пользователя, секунд
     */
    public function resolveExpirationInterval($userId): int
    {
        return Auth::EXPIRATION_INTERVAL;
    }

    /**
     * Наибольший срок жизни сессии, секунд: применяется, пока пользователь неизвестен
     * (массовые проверки и чистка), чтобы не обрывать сессии с более долгим сроком
     */
    public function resolveMaxExpirationInterval(): int
    {
        return Auth::EXPIRATION_INTERVAL;
    }

    /**
     * @return mixed
     * @throws Exception
     */
    public function add($data)
    {
        $this->adjustDataAndFields($data);

        if (isset($data['ip'])) {
            $ip = $data['ip'];
            unset($data['ip']);
        }

        $q = "INSERT INTO `" . $this->getTable() . "` SET " . $this->makeSetCondition($data);

        if (isset($ip)) {
            $ip = ip2long($ip) === false ? 0 : $ip;
            $q .= ", `ip` = INET_ATON('$ip')";
        }

        return $this->db->query($q);
    }

    public function whereExpired()
    {
        return $this->where($this->makeExpirationCondition('<'));
    }

    public function whereNotExpired()
    {
        return $this->where($this->makeExpirationCondition('>='));
    }

    /**
     * Продлевает сессию, сдвигая начало отсчета на текущий момент
     */
    public function renew()
    {
        return $this->updateOperation($this->getAlias() . '.`created_at` = NOW()');
    }

    /**
     * Пользователь актуальной сессии. whereNotExpired() отсеивает сессии по наибольшему сроку,
     * поэтому здесь срок уточняется по владельцу сессии
     *
     * @return mixed
     */
    public function userId()
    {
        $row = (clone $this)
            ->select('user_id')
            ->select('created_at')
            ->first();

        if (empty($row['user_id'])) {
            return null;
        }

        $startedAt = strtotime((string)($row['created_at'] ?? ''));
        if (false === $startedAt) {
            return null;
        }

        $userId = $row['user_id'];
        return $startedAt + $this->resolveExpirationInterval($userId) >= time() ? $userId : null;
    }

    private function makeExpirationCondition(string $operator): string
    {
        return $this->getAlias() . '.`created_at` ' . $operator
            . ' NOW() - INTERVAL ' . $this->resolveMaxExpirationInterval() . ' SECOND';
    }
}
