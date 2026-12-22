<?php

namespace App\Models;

use App\Models\Concerns\HasMediaUrls;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Event extends Model
{
    use HasMediaUrls {
        attributesToArray as mediaAttributesToArray;
    }

    protected $fillable = ['title', 'slug', 'description', 'venue', 'event_date', 'youtube_url', 'youtube_id',
        'thumbnail', 'is_live', 'is_published', 'gallery_album_id'];

    protected array $mediaFields = ['thumbnail' => 'thumbnail_url'];

    protected function casts(): array
    {
        return ['event_date' => 'datetime:Y-m-d H:i', 'is_live' => 'boolean', 'is_published' => 'boolean'];
    }

    public function album(): BelongsTo
    {
        return $this->belongsTo(GalleryAlbum::class, 'gallery_album_id');
    }

    /** Accepts any YouTube URL form (watch, youtu.be, embed, live, shorts) or a bare id. */
    public static function extractYoutubeId(?string $url): ?string
    {
        if (! $url) {
            return null;
        }
        if (preg_match('~^[A-Za-z0-9_-]{11}$~', $url)) {
            return $url;
        }
        if (preg_match('~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|live/|shorts/|v/))([A-Za-z0-9_-]{11})~', $url, $m)) {
            return $m[1];
        }

        return null;
    }

    public function attributesToArray(): array
    {
        $array = $this->mediaAttributesToArray();
        if (! $array['thumbnail_url'] && $this->youtube_id) {
            $array['thumbnail_url'] = "https://i.ytimg.com/vi/{$this->youtube_id}/hqdefault.jpg";
        }

        return $array;
    }
}
