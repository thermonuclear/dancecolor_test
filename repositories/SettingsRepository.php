<?php

declare(strict_types=1);

namespace app\repositories;

use app\models\Setting;

/**
 * Настройки расчёта: читаются один раз за запрос.
 */
final class SettingsRepository implements SettingsRepositoryInterface
{
    /**
     * @var array<string, string>|null
     */
    private ?array $cache = null;

    /**
     * Все настройки в виде «ключ => значение».
     *
     * @return array<string, string>
     */
    public function findAll(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        /** @var Setting[] $settings */
        $settings = Setting::find()->all();

        $result = [];
        foreach ($settings as $setting) {
            $result[(string) $setting->key] = (string) $setting->value;
        }

        return $this->cache = $result;
    }

    /**
     * Числовая настройка с значением по умолчанию.
     */
    public function findInt(string $key, int $default = 0): int
    {
        $values = $this->findAll();

        return array_key_exists($key, $values) ? (int) $values[$key] : $default;
    }
}
