<?php

namespace App\Core\Support;

use DateTimeZone;

final class Timezone
{
    public const DEFAULT_ADMIN_TIMEZONE = 'Pacific/Auckland';

    public static function admin(): string
    {
        $configured = config('chassis.admin_timezone', self::DEFAULT_ADMIN_TIMEZONE);

        if (is_string($configured) && $configured !== '' && in_array($configured, DateTimeZone::listIdentifiers(), true)) {
            return $configured;
        }

        return self::DEFAULT_ADMIN_TIMEZONE;
    }
}
