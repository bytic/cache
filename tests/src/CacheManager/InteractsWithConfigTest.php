<?php

namespace Nip\Cache\Tests\CacheManager;

use InvalidArgumentException;
use Nip\Cache\CacheManager;
use Nip\Cache\Stores\Repository;
use Nip\Cache\Tests\AbstractTest;
use Nip\Config\Config;
use Nip\Container\Container;
use Nip\Container\Utility\Container as ContainerUtility;

/**
 * Class InteractsWithConfigTest
 * @package Nip\Cache\Tests\CacheManager
 */
class InteractsWithConfigTest extends AbstractTest
{
    /**
     * @var Container|null
     */
    protected $previousContainer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previousContainer = Container::getInstance();
    }

    protected function tearDown(): void
    {
        $this->useContainer($this->previousContainer);
        parent::tearDown();
    }

    public function test_default_store_from_config()
    {
        $this->useConfig([
            'default' => 'main',
            'stores' => ['main' => ['driver' => 'file', 'path' => CACHE_PATH]],
        ]);

        $manager = new CacheManager();

        self::assertSame('main', $manager->getDefaultStore());
        self::assertInstanceOf(Repository::class, $manager->store());
        self::assertSame($manager->store('main'), $manager->store());
        self::assertTrue($manager->store()->set('key', 'value'));
        self::assertSame('value', $manager->store()->get('key'));
    }

    public function test_default_store_without_cache_config()
    {
        $this->useConfig([]);

        self::assertSame('file', (new CacheManager())->getDefaultStore());
    }

    public function test_unknown_default_store()
    {
        $this->useConfig(['default' => 'missing']);

        $this->expectException(InvalidArgumentException::class);
        (new CacheManager())->store();
    }

    protected function useConfig(array $cache)
    {
        $container = new Container();
        $container->set('config', new Config(['cache' => $cache]));
        $this->useContainer($container);
    }

    protected function useContainer(Container $container)
    {
        Container::setInstance($container);
        // The app() helper keeps its own reference
        ContainerUtility::container(true);
    }
}
