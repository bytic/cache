<?php

namespace Nip\Cache\CacheManager;

/**
 * Trait InteractsWithConfig
 * @package Nip\Cache\CacheManager
 */
trait InteractsWithConfig
{
    /**
     * @param $name
     * @param null $default
     * @return array|null
     */
    protected function getConfigStore($name, $default = null)
    {
        return $this->getConfig('stores.' . $name, $default);
    }

    /**
     * Get a value from the cache configuration. Nested values are returned as arrays.
     *
     * @param string $name
     * @param mixed $default
     * @return mixed
     */
    protected function getConfig($name, $default = null)
    {
        if (!function_exists('config') || !function_exists('app')) {
            return $default;
        }
        try {
            $config = config();
        } catch (\Exception $e) {
            return $default;
        }
        $configName = "cache.{$name}";
        if (!$config->has($configName)) {
            return $default;
        }

        $value = $config->get($configName);

        // Single values, such as the name of the default store, are not Config objects
        return is_object($value) && method_exists($value, 'toArray') ? $value->toArray() : $value;
    }
}
