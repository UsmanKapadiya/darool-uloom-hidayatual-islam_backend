<?php

namespace App\Models\Concerns;

use App\Support\Media;
use App\Support\PublicCache;

/**
 * Models list their file columns in $mediaFields (column => json key for the URL).
 * Full URLs are added to the JSON output; files are removed when the record is
 * deleted; any write invalidates the public API cache.
 */
trait HasMediaUrls
{
    public static function bootHasMediaUrls(): void
    {
        static::saved(fn () => PublicCache::flush());
        static::deleted(function ($model) {
            Media::delete(...array_map(fn ($col) => $model->getRawOriginal($col), array_keys($model->mediaFields ?? [])));
            PublicCache::flush();
        });
    }

    public function attributesToArray(): array
    {
        $array = parent::attributesToArray();
        foreach ($this->mediaFields ?? [] as $column => $urlKey) {
            $array[$urlKey] = Media::url($this->attributes[$column] ?? null);
        }

        return $array;
    }

    /** @return array<string,string> */
    public function mediaColumns(): array
    {
        return $this->mediaFields ?? [];
    }
}
