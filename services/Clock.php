<?php

declare(strict_types=1);

namespace app\services;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Текущее время по Москве; фиксированное время используется в тестах.
 */
final class Clock
{
    private readonly DateTimeZone $timezone;

    public function __construct(private readonly ?DateTimeImmutable $fixed = null)
    {
        $this->timezone = new DateTimeZone('Europe/Moscow');
    }

    /**
     * Момент расчёта.
     */
    public function now(): DateTimeImmutable
    {
        return $this->fixed ?? new DateTimeImmutable('now', $this->timezone);
    }

    /**
     * Часовой пояс магазина.
     */
    public function timezone(): DateTimeZone
    {
        return $this->timezone;
    }
}
