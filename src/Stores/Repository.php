<?php

namespace Nip\Cache\Stores;

use Closure;
use LogicException;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\Cache\Adapter\TagAwareAdapterInterface;
use Symfony\Component\Cache\Psr16Cache;

/**
 * Class Repository
 * @package Nip\Cache\Stores
 */
class Repository extends Psr16Cache
{
    /**
     * @var CacheItemPoolInterface
     */
    private $adapter;

    public function __construct(CacheItemPoolInterface $pool)
    {
        parent::__construct($pool);
        $this->adapter = $pool;
    }

    /**
     * The PSR-6 pool behind this store, for code that needs Symfony's cache contracts.
     *
     * @return CacheItemPoolInterface
     */
    public function getAdapter()
    {
        return $this->adapter;
    }

    /**
     * Save values with tags, so that they can be removed together with invalidateTags().
     *
     * @param string|string[] $tags
     * @return TaggedRepository
     */
    public function tags($tags)
    {
        return new TaggedRepository($this->tagAwareAdapter(), (array) $tags);
    }

    /**
     * Remove every value that has at least one of the tags.
     *
     * @param string|string[] $tags
     * @return bool
     */
    public function invalidateTags($tags)
    {
        return $this->tagAwareAdapter()->invalidateTags((array) $tags);
    }

    /**
     * @return TagAwareAdapterInterface
     */
    private function tagAwareAdapter()
    {
        if (!$this->adapter instanceof TagAwareAdapterInterface) {
            throw new LogicException('This cache store has no tags. Set "tags" => true in its configuration.');
        }

        return $this->adapter;
    }

    /**
     * Get an item from the cache, or execute the given Closure and store the result.
     *
     * @param  string  $key
     * @param  \DateTimeInterface|\DateInterval|int|null  $ttl
     * @param  \Closure  $callback
     * @return mixed
     */
    public function remember($key, $ttl, Closure $callback)
    {
        if ($this->has($key)) {
            return $this->get($key);
        }

        $this->set($key, $value = $callback(), $ttl);

        return $value;
    }
}
