<?php

namespace App\Models;

use App\Models\Concerns\HasMediaUrls;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GalleryImage extends Model
{
    use HasMediaUrls;

    protected $fillable = ['gallery_album_id', 'path', 'thumb_path', 'caption', 'width', 'height', 'sort_order'];

    protected array $mediaFields = ['path' => 'url', 'thumb_path' => 'thumb_url'];

    protected $hidden = ['path', 'thumb_path'];

    protected function casts(): array
    {
        return ['width' => 'integer', 'height' => 'integer', 'sort_order' => 'integer'];
    }

    protected static function booted(): void
    {
        // If this photo was the album cover, fall back to the first remaining photo
        static::deleting(function (GalleryImage $img) {
            GalleryAlbum::where('id', $img->gallery_album_id)
                ->whereIn('cover_image', array_filter([$img->getRawOriginal('path'), $img->getRawOriginal('thumb_path')]))
                ->update(['cover_image' => null]);
        });
    }

    public function album(): BelongsTo
    {
        return $this->belongsTo(GalleryAlbum::class, 'gallery_album_id');
    }
}
