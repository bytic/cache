<?php

namespace Nip\Cache\Tests\CacheManager;

use InvalidArgumentException;
use LogicException;
use Nip\Cache\CacheManager;
use Nip\Cache\Tests\AbstractTest;
use Nip\Config\Config;
use Nip\Container\Container;
use Nip\Container\Utility\Container as ContainerUtility;
use PDO;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Adapter\NullAdapter;

/**
 * Class DriversTest
 * @package Nip\Cache\Tests\CacheManager
 */
class DriversTest extends AbstractTest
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
        Container::setInstance($this->previousContainer);
        ContainerUtility::container(true);
        parent::tearDown();
    }

    public function test_array_and_null_drivers()
    {
        $manager = $this->manager(['a' => ['driver' => 'array'], 'n' => ['driver' => 'null']]);

        self::assertInstanceOf(ArrayAdapter::class, $manager->store('a')->getAdapter());
        self::assertTrue($manager->store('a')->set('key', 'value'));
        self::assertSame('value', $manager->store('a')->get('key'));

        self::assertInstanceOf(NullAdapter::class, $manager->store('n')->getAdapter());
        self::assertNull($manager->store('n')->get('key'));
    }

    public function test_file_driver_namespace()
    {
        $manager = $this->manager([
            'one' => ['driver' => 'file', 'path' => CACHE_PATH, 'namespace' => 'one'],
            'two' => ['driver' => 'file', 'path' => CACHE_PATH, 'namespace' => 'two'],
        ]);
        $manager->store('one')->set('key', 'value');

        self::assertSame('value', $manager->store('one')->get('key'));
        self::assertFalse($manager->store('two')->has('key'));
    }

    /**
     * @requires extension pdo_sqlite
     */
    public function test_database_driver()
    {
        $pdo = new PDO('sqlite::memory:');
        $manager = $this->manager([
            'db' => ['driver' => 'database', 'connection' => $pdo, 'table' => 'my_cache', 'tags' => true],
        ]);
        $store = $manager->store('db');
        $store->tags('posts')->set('key', ['a' => 1]);

        self::assertSame(['a' => 1], $store->get('key'));
        self::assertGreaterThan(0, (int) $pdo->query('SELECT COUNT(*) FROM my_cache')->fetchColumn());

        $store->invalidateTags('posts');
        self::assertFalse($store->has('key'));
    }

    public function test_database_driver_needs_connection()
    {
        $this->expectException(InvalidArgumentException::class);
        (new CacheManager())->createDriver('database');
    }

    /**
     * @requires extension redis
     */
    public function test_redis_driver()
    {
        if (!getenv('REDIS_HOST')) {
            self::markTestSkipped('Set REDIS_HOST to run this test.');
        }
        $config = [
            'driver' => 'redis',
            'host' => getenv('REDIS_HOST'),
            'port' => getenv('REDIS_PORT') ?: 6379,
            'password' => getenv('REDIS_PASSWORD') ?: null,
            'database' => 1,
            'tags' => true,
        ];
        $manager = $this->manager(['r' => $config, 'other' => ['namespace' => 'other'] + $config]);
        $store = $manager->store('r');
        $manager->store('other')->set('key', 'other');
        $store->tags(['posts'])->set('key', 'value', 60);
        self::assertSame('value', $store->get('key'));

        $store->invalidateTags(['posts']);
        self::assertFalse($store->has('key'));

        self::assertTrue($store->clear());
        self::assertSame('other', $manager->store('other')->get('key'));
        $manager->store('other')->clear();
    }

    public function test_service_driver()
    {
        $manager = $this->manager(['s' => ['driver' => 'service', 'id' => 'my.pool'], 'bad' => [
            'driver' => 'service',
            'id' => 'config',
        ]]);
        $pool = new ArrayAdapter();
        Container::getInstance()->set('my.pool', $pool);

        self::assertSame($pool, $manager->store('s')->getAdapter());

        $this->expectException(InvalidArgumentException::class);
        $manager->store('bad');
    }

    public function test_extend()
    {
        $manager = $this->manager(['custom' => ['driver' => 'mine', 'lifetime' => 5]]);
        $received = null;
        $manager->extend('mine', function (array $config) use (&$received) {
            $received = $config;

            return new ArrayAdapter();
        });

        self::assertTrue($manager->store('custom')->set('key', 1));
        self::assertSame(5, $received['lifetime']);
    }

    public function test_tags()
    {
        $store = $this->manager(['t' => ['driver' => 'array', 'tags' => true]])->store('t');

        $store->tags(['posts', 'user.5'])->set('one', 1);
        self::assertSame(2, $store->tags('posts')->remember('two', 60, function () {
            return 2;
        }));
        $store->tags('users')->setMultiple(['three' => 3, 'four' => 4]);
        $store->set('five', 5);
        self::assertSame(1, $store->tags('other')->get('one'));

        self::assertTrue($store->invalidateTags('posts'));

        self::assertSame(
            ['one' => null, 'two' => null, 'three' => 3, 'four' => 4, 'five' => 5],
            iterator_to_array($store->getMultiple(['one', 'two', 'three', 'four', 'five']))
        );
    }

    public function test_tags_expire()
    {
        $store = $this->manager(['t' => ['driver' => 'array', 'tags' => true]])->store('t');
        $store->tags('posts')->set('old', 1, -1);

        self::assertFalse($store->has('old'));
    }

    public function test_tags_must_be_enabled()
    {
        $this->expectException(LogicException::class);
        $this->manager(['t' => ['driver' => 'array']])->store('t')->tags('posts');
    }

    protected function manager(array $stores): CacheManager
    {
        $container = new Container();
        $container->set('config', new Config(['cache' => ['stores' => $stores]]));
        Container::setInstance($container);
        ContainerUtility::container(true);

        return new CacheManager();
    }
}
