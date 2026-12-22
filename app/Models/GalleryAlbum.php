<?php

namespace App\Models;

use App\Models\Concerns\HasMediaUrls;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class GalleryAlbum extends Model
{
    use HasMediaUrls {
        attributesToArray as mediaAttributesToArray;
    }

    public const CATEGORIES = [
        'campus' => 'Campus & Masjid',
        'deeni' => 'Deeni Education',
        'skill' => 'Skill Classes',
        'events' => 'Events & Jalsa',
        'construction' => 'Construction',
        'ramadan' => 'Ramadan',
    ];

    protected $fillable = ['title', 'slug', 'category', 'description', 'cover_image', 'event_date',
        'is_published', 'is_featured', 'sort_order'];

    protected array $mediaFields = ['cover_image' => 'cover_url'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'is_featured' => 'boolean', 'event_date' => 'date:Y-m-d',
            'sort_order' => 'integer'];
    }

    public function images(): HasMany
    {
        return $this->hasMany(GalleryImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function firstImage(): HasOne
    {
        return $this->hasOne(GalleryImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('is_published', true)->orderBy('sort_order')->orderByDesc('event_date')->orderByDesc('id');
    }

    /** Cover falls back to the first photo's thumbnail when none is set. */
    public function attributesToArray(): array
    {
        $array = $this->mediaAttributesToArray();
        if (! $array['cover_url']) {
            $first = $this->relationLoaded('firstImage') ? $this->firstImage
                : ($this->relationLoaded('images') ? $this->images->first() : null);
            if ($first) {
                $array['cover_url'] = \App\Support\Media::url($first->getRawOriginal('thumb_path') ?: $first->getRawOriginal('path'));
            }
        }

        return $array;
    }

    protected static function booted(): void
    {
        // Delete files of child images too (cascade in DB does not fire model events)
        static::deleting(fn (GalleryAlbum $album) => $album->images()->get()->each->delete());
    }
}
