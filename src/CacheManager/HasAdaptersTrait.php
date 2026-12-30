<?php

namespace Nip\Cache\CacheManager;

use Closure;
use InvalidArgumentException;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\Cache\Adapter\AbstractAdapter;
use Symfony\Component\Cache\Adapter\ApcuAdapter;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;
use Symfony\Component\Cache\Adapter\NullAdapter;
use Symfony\Component\Cache\Adapter\PdoAdapter;
use Symfony\Component\Cache\Adapter\RedisAdapter;

/**
 * Trait HasDriversTrait
 * @package Nip\Cache\Traits
 */
trait HasAdaptersTrait
{
    /**
     * Functions that create the drivers registered with extend().
     *
     * @var array<string, Closure>
     */
    protected $customDrivers = [];

    /**
     * @return string
     */
    public function getDefaultDriver()
    {
        return 'file';
    }

    /**
     * Register a driver. The function gets the configuration of the store and returns a PSR-6 pool.
     *
     * @param string $name
     * @param Closure $creator
     * @return $this
     */
    public function extend($name, Closure $creator)
    {
        $this->customDrivers[$name] = $creator;

        return $this;
    }

    /**
     * @param $name
     * @param $config
     * @return AbstractAdapter|CacheItemPoolInterface
     */
    public function createDriver($name, $config = [])
    {
        if (isset($this->customDrivers[$name])) {
            return ($this->customDrivers[$name])($config);
        }

        $driverMethod = 'create' . ucfirst($name) . 'Driver';
        if (method_exists($this, $driverMethod)) {
            return $this->{$driverMethod}($config);
        } else {
            throw new InvalidArgumentException("Driver [{$name}] is not supported.");
        }
    }

    /**
     * Create an instance of the php file cache driver.
     *
     * @param array $config
     * @return FilesystemAdapter
     */
    protected function createFileDriver(array $config)
    {
        $directory = isset($config['path']) ? $config['path'] : cache_path();

        return new FilesystemAdapter($config['namespace'] ?? '', (int) ($config['lifetime'] ?? 0), $directory);
    }

    /**
     * Values are kept in memory until the end of the request.
     *
     * @param array $config
     * @return ArrayAdapter
     */
    protected function createArrayDriver(array $config)
    {
        return new ArrayAdapter((int) ($config['lifetime'] ?? 0));
    }

    /**
     * Nothing is stored.
     *
     * @param array $config
     * @return NullAdapter
     */
    protected function createNullDriver(array $config)
    {
        return new NullAdapter();
    }

    /**
     * @param array $config
     * @return ApcuAdapter
     */
    protected function createApcuDriver(array $config)
    {
        return new ApcuAdapter($this->sharedNamespace($config), (int) ($config['lifetime'] ?? 0));
    }

    /**
     * Options: "connection" (a Redis client), or "dsn", or "host", "port", "password" and "database".
     *
     * @param array $config
     * @return RedisAdapter
     */
    protected function createRedisDriver(array $config)
    {
        $connection = $config['connection']
            ?? RedisAdapter::createConnection($config['dsn'] ?? $this->redisDsn($config), $config['options'] ?? []);

        return new RedisAdapter($connection, $this->sharedNamespace($config), (int) ($config['lifetime'] ?? 0));
    }

    /**
     * Options: "connection" (a PDO object) or "dsn", with "username" and "password", and "table".
     * The table is created when the first value is saved.
     *
     * @param array $config
     * @return PdoAdapter
     */
    protected function createDatabaseDriver(array $config)
    {
        $connection = $config['connection'] ?? $config['dsn'] ?? null;
        if ($connection === null) {
            throw new InvalidArgumentException('The database cache driver needs a "connection" or a "dsn".');
        }

        $options = array_filter([
            'db_table' => $config['table'] ?? null,
            'db_username' => $config['username'] ?? null,
            'db_password' => $config['password'] ?? null,
        ], static function ($value) {
            return $value !== null;
        });

        return new PdoAdapter($connection, $config['namespace'] ?? '', (int) ($config['lifetime'] ?? 0), $options);
    }

    /**
     * Use a pool from the container, for example "cache.app" of Symfony's FrameworkBundle.
     *
     * @param array $config
     * @return CacheItemPoolInterface
     */
    protected function createServiceDriver(array $config)
    {
        if (empty($config['id'])) {
            throw new InvalidArgumentException('The service cache driver needs the "id" of a service.');
        }

        $pool = app($config['id']);
        if (!$pool instanceof CacheItemPoolInterface) {
            throw new InvalidArgumentException("Service [{$config['id']}] is not a PSR-6 cache pool.");
        }

        return $pool;
    }

    /**
     * Redis and APCu can be shared with other applications. Without a namespace, clear() would empty them completely.
     *
     * @param array $config
     * @return string
     */
    private function sharedNamespace(array $config)
    {
        return ($config['namespace'] ?? '') ?: 'bytic';
    }

    /**
     * @param array $config
     * @return string
     */
    private function redisDsn(array $config)
    {
        $password = (string) ($config['password'] ?? '');

        return 'redis://'
            . ($password === '' ? '' : rawurlencode($password) . '@')
            . ($config['host'] ?? '127.0.0.1') . ':' . ($config['port'] ?? 6379)
            . '/' . ($config['database'] ?? 0);
    }
}
