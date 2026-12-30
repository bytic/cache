<?php

namespace Nip\Cache\CacheManager;

use InvalidArgumentException;
use Nip\Cache\Stores\Repository;
use Symfony\Component\Cache\Adapter\AdapterInterface;
use Symfony\Component\Cache\Adapter\ProxyAdapter;
use Symfony\Component\Cache\Adapter\TagAwareAdapter;
use Symfony\Component\Cache\Adapter\TagAwareAdapterInterface;

/**
 * Trait HasRepositoryTrait
 * @package Nip\Cache\Traits
 */
trait HasStoresTrait
{
    /**
     * The array of resolved cache stores.
     *
     * @var array
     */
    protected $stores = [];

    /**
     * Get a cache store instance by name.
     *
     * @param string|null $name
     * @return Repository
     */
    public function store($name = null)
    {
        $name = $name ?: $this->getDefaultStore();
        return $this->getStore($name);
    }

    /**
     * Get the default cache driver name.
     *
     * @return string
     */
    public function getDefaultStore()
    {
        return $this->getConfig('default', 'file');
    }

    /**
     * Attempt to get the store from the local cache.
     *
     * @param string $name
     * @return Repository
     */
    protected function getStore($name)
    {
        $this->stores[$name] = $this->stores[$name] ?? $this->resolve($name);
        return $this->stores[$name];
    }

    /**
     * @param $name
     * @return Repository
     */
    protected function resolve($name)
    {
        $config = $this->getConfigStore($name);

        if (is_null($config)) {
            if ($name == 'file') {
                $config = ['driver' => 'file'];
            } else {
                throw new InvalidArgumentException("Cache store [{$name}] is not defined.");
            }
        }

        $driver = $this->createDriver($config['driver'], $config);
        if (!empty($config['tags']) && !$driver instanceof TagAwareAdapterInterface) {
            $driver = new TagAwareAdapter(
                $driver instanceof AdapterInterface ? $driver : new ProxyAdapter($driver)
            );
        }

        return $this->repository($driver);
    }

    /**
     * @param $driver
     * @return Repository
     */
    protected function repository($driver)
    {
        return new Repository($driver);
    }
}
