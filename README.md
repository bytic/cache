# Bytic Cache

[![Latest Version on Packagist](https://img.shields.io/packagist/v/bytic/cache.svg?style=flat-square)](https://packagist.org/packages/bytic/cache)
[![Latest Stable Version](https://poser.pugx.org/bytic/cache/v/stable)](https://packagist.org/packages/bytic/cache)
[![Latest Unstable Version](https://poser.pugx.org/bytic/cache/v/unstable)](https://packagist.org/packages/bytic/cache)

[![Software License](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](LICENSE)
[![Build Status](https://img.shields.io/travis/bytic/cache/master.svg?style=flat-square)](https://travis-ci.org/bytic/cache)
[![SensioLabsInsight](https://insight.sensiolabs.com/projects/f59a8256-9bc0-4443-ae3c-488516d6a3e6/mini.png)](https://insight.sensiolabs.com/projects/f59a8256-9bc0-4443-ae3c-488516d6a3e6)
[![Quality Score](https://img.shields.io/scrutinizer/g/bytic/cache.svg?style=flat-square)](https://scrutinizer-ci.com/g/bytic/cache)
[![StyleCI](https://styleci.io/repos/118474281/shield?branch=master)](https://styleci.io/repos/118474281)
[![Total Downloads](https://img.shields.io/packagist/dt/bytic/cache.svg?style=flat-square)](https://packagist.org/packages/bytic/cache)

### Compatibility

Symfony Cache 6, 7, and 8 are supported. Symfony Cache 8 requires PHP 8.4 or newer; Composer selects a compatible Symfony version for the installed PHP version.

### Stores

Stores are defined in `config/cache.php`. Without configuration, the `file` store is used.

```php
return [
    'default' => 'main',
    'stores' => [
        'main' => ['driver' => 'file'],
        'posts' => ['driver' => 'redis', 'host' => '127.0.0.1', 'namespace' => 'my_app', 'tags' => true],
    ],
];
```

```php
$store = app('cache')->store('posts');
$store->remember('post.1', 3600, fn () => loadPost(1));
```

| Driver | Options |
| --- | --- |
| `file` | `path` |
| `array` | values last until the end of the request |
| `null` | stores nothing |
| `apcu` | needs `ext-apcu` |
| `redis` | `dsn`, or `host`, `port`, `password`, `database`, or a client in `connection`; needs `ext-redis` or `predis/predis` |
| `database` | `dsn`, `username`, `password`, or a `PDO` object in `connection`; `table` |
| `service` | `id` of a PSR-6 pool in the container, such as Symfony's `cache.app` |

`file`, `apcu`, `redis` and `database` also accept `namespace`, and all of these and `array` accept `lifetime`, the
default number of seconds a value is kept.

Set a `namespace` for each application that shares a Redis or APCu server. Without one they all use `bytic`, and
`clear()` empties the cache of all of them.

Add your own driver with a function that returns a PSR-6 pool:

```php
app('cache')->extend('memcached', fn (array $config) => new MemcachedAdapter($client));
```

### Tags

Set `'tags' => true` on a store to group values and remove them together:

```php
$store->tags(['posts', 'user.5'])->set('post.1', $post);
$store->tags('posts')->remember('post.list', 3600, fn () => loadPosts());

$store->invalidateTags('posts');
```

### Inspiration
* https://github.com/illuminate/cache
