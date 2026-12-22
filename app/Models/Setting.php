<?php

namespace App\Models;

use App\Support\PublicCache;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return ['value' => 'array'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => PublicCache::flush());
    }

    public static function group(string $key, array $default = []): array
    {
        return array_replace($default, static::query()->where('key', $key)->value('value') ?? []);
    }

    /** @return array<string,array> */
    public static function groups(array $keys): array
    {
        $rows = static::query()->whereIn('key', $keys)->get()->pluck('value', 'key');

        return collect($keys)->mapWithKeys(fn ($k) => [$k => $rows[$k] ?? []])->all();
    }
}
