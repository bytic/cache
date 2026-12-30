<?php

namespace Nip\Cache\Stores;

use Symfony\Component\Cache\Adapter\TagAwareAdapterInterface;

/**
 * A store that adds the same tags to every value it saves. Values are read and deleted by key, as in any store.
 *
 * @package Nip\Cache\Stores
 */
class TaggedRepository extends Repository
{
    /**
     * @var TagAwareAdapterInterface
     */
    private $pool;

    /**
     * @var string[]
     */
    private $tags;

    /**
     * @param TagAwareAdapterInterface $pool
     * @param string[] $tags
     */
    public function __construct(TagAwareAdapterInterface $pool, array $tags)
    {
        parent::__construct($pool);
        $this->pool = $pool;
        $this->tags = $tags;
    }

    /**
     * @inheritDoc
     */
    public function set($key, $value, $ttl = null): bool
    {
        return $this->setMultiple([$key => $value], $ttl);
    }

    /**
     * @inheritDoc
     */
    public function setMultiple($values, $ttl = null): bool
    {
        $saved = true;
        foreach ($values as $key => $value) {
            $item = $this->pool->getItem((string) $key)->set($value)->tag($this->tags);
            if ($ttl !== null) {
                $item->expiresAfter($ttl);
            }
            $saved = $this->pool->saveDeferred($item) && $saved;
        }

        return $this->pool->commit() && $saved;
    }
}
