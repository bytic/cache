<?php

namespace Nip\Cache\Tests\CacheManager;

use Mockery\Mock;
use Nip\Cache\CacheManager;
use Nip\Cache\Stores\Repository;
use Nip\Cache\Tests\AbstractTest;

/**
 * Class HasStoresTraitTest
 * @package Nip\Cache\Tests\CacheManager
 */
class HasStoresTraitTest extends AbstractTest
{
    public function test_store_default_no_name()
    {
        /** @var Mock|CacheManager $manager */
        $manager = \Mockery::mock(CacheManager::class)->shouldAllowMockingProtectedMethods()->makePartial();
        $manager->shouldReceive('getDefaultStore')->andReturn('default_value');
        $manager->shouldReceive('getStore')->with('default_value')->andReturn(true);

        self::assertTrue($manager->store(null));
        self::assertTrue($manager->store(0));
        self::assertTrue($manager->store(''));
    }

    public function test_store_file_no_config()
    {
        /** @var Mock|CacheManager $manager */
        $manager = \Mockery::mock(CacheManager::class)->shouldAllowMockingProtectedMethods()->makePartial();
        $manager->shouldReceive('getConfig')->andReturnUsing(function ($name, $default) {
            return $default;
        });

        $store = $manager->store();
        self::assertInstanceOf(Repository::class, $store);
    }

    public function test_file_store_cache_operations()
    {
        $manager = \Mockery::mock(CacheManager::class)->shouldAllowMockingProtectedMethods()->makePartial();
        $manager->shouldReceive('getConfig')->andReturnUsing(function ($name, $default) {
            return $default;
        });

        $store = $manager->store();
        self::assertTrue($store->setMultiple(['first' => 'one', 'second' => 'two']));
        $values = [];
        foreach ($store->getMultiple(['first', 'second']) as $key => $value) {
            $values[$key] = $value;
        }
        self::assertSame(['first' => 'one', 'second' => 'two'], $values);
        self::assertSame('one', $store->remember('first', 10, function () {
            return 'replacement';
        }));
        self::assertTrue($store->deleteMultiple(['first', 'second']));
        self::assertFalse($store->has('first'));
        self::assertFalse($store->has('second'));
    }
}
