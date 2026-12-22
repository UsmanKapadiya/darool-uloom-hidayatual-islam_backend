<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Versioned cache for public API responses. Any admin write bumps the version,
 * so every cached public payload is invalidated at once (works with any cache driver).
 */
class PublicCache
{
    private const VERSION_KEY = 'public_api_version';

    public static function remember(string $key, Closure $callback, int $seconds = 600): mixed
    {
        $version = Cache::get(self::VERSION_KEY, 1);

        // Cache plain JSON-shaped arrays, never Eloquent objects: Laravel only
        // unserializes allow-listed classes from persistent cache stores.
        return Cache::remember("public:v{$version}:{$key}", $seconds,
            fn () => json_decode(json_encode($callback()), true));
    }

    public static function flush(): void
    {
        Cache::forever(self::VERSION_KEY, (int) Cache::get(self::VERSION_KEY, 1) + 1);
    }
}
