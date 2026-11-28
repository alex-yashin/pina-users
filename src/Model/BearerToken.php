<?php

namespace PinaUsers\Model;

class BearerToken
{
    private const PREFIX = 'Bearer ';
    // REDIRECT_ - вариант заголовка после mod_rewrite в Apache
    private const HEADERS = ['HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION'];

    public static function parse(): string
    {
        foreach (self::HEADERS as $header) {
            $value = trim((string)($_SERVER[$header] ?? ''));
            if (0 === strncasecmp($value, self::PREFIX, strlen(self::PREFIX))) {
                return trim(substr($value, strlen(self::PREFIX)));
            }
        }

        return '';
    }
}
