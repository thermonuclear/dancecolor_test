<?php

declare(strict_types=1);

namespace app\repositories;

/**
 * Контракт запросов настроек.
 */
interface SettingsRepositoryInterface
{
    /**
     * @return array<string, string>
     */
    public function findAll(): array;

    public function findInt(string $key, int $default = 0): int;
}
